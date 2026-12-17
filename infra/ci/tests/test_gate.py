import json
import os
import pathlib
import subprocess
import sys
import tempfile
import unittest

GATE = pathlib.Path(__file__).resolve().parents[1] / "gate.py"
SHA = "a" * 40


class GateTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.root = pathlib.Path(self.tmp.name)
        self.checks = self.root / "checks"
        self.checks.mkdir()
        (self.root / "log.txt").write_text("Synthetic check evidence\n")

    def run_gate(self, *args):
        return subprocess.run([sys.executable, str(GATE), *args], capture_output=True, text=True)

    def record(self, name="test", status="PASS", sha=SHA, run="42", environment="ci", optional=False):
        args = ["record", "--run-id", run, "--sha", sha, "--environment", environment,
                "--directory", str(self.checks), "--name", name, "--result", status,
                "--evidence", "log.txt"]
        if optional:
            args.append("--optional")
        return self.run_gate(*args)

    def evaluate(self, sha=SHA, run="42", environment="ci", required="test", artifact=None):
        args = ["evaluate", "--stage", "ci", "--run-id", run, "--sha", sha,
                "--environment", environment, "--directory", str(self.checks),
                "--required", required, "--output", str(self.root / "gate.json")]
        if artifact:
            args += ["--artifact-sha256", artifact]
        result = self.run_gate(*args)
        return result, json.loads((self.root / "gate.json").read_text())

    def test_valid_evidence_approves(self):
        self.assertEqual(self.record().returncode, 0)
        result, report = self.evaluate()
        self.assertEqual(result.returncode, 0)
        self.assertEqual(report["approval_decision"], "CI_APPROVED")

    def test_every_nonpassing_mandatory_status_rejects(self):
        for status in ("FAIL", "BLOCKED", "PENDING_VERIFICATION", "NOT_APPLICABLE"):
            with self.subTest(status=status):
                self.record(status=status, optional=status == "NOT_APPLICABLE")
                result, report = self.evaluate()
                self.assertNotEqual(result.returncode, 0)
                self.assertEqual(report["approval_decision"], "CI_REJECTED")

    def test_missing_skipped_or_cancelled_evidence_rejects(self):
        result, report = self.evaluate()
        self.assertNotEqual(result.returncode, 0)
        self.assertIn("missing", report["failure_reason"])

    def test_stale_sha_run_environment_or_artifact_rejects(self):
        self.record()
        for kwargs in ({"sha": "b" * 40}, {"run": "43"}, {"environment": "campus-vps"},
                       {"artifact": "c" * 64}):
            with self.subTest(kwargs=kwargs):
                result, report = self.evaluate(**kwargs)
                self.assertNotEqual(result.returncode, 0)
                self.assertEqual(report["approval_decision"], "CI_REJECTED")

    def test_artifact_bind_refuses_different_release(self):
        self.record()
        first = self.run_gate("bind", "--run-id", "42", "--sha", SHA, "--environment", "ci",
                              "--directory", str(self.checks), "--artifact-sha256", "c" * 64)
        second = self.run_gate("bind", "--run-id", "42", "--sha", SHA, "--environment", "ci",
                               "--directory", str(self.checks), "--artifact-sha256", "d" * 64)
        self.assertEqual(first.returncode, 0)
        self.assertNotEqual(second.returncode, 0)

    def test_check_wrapper_propagates_failure_after_recording_it(self):
        env = {**os.environ, "GATE_RUN_ID": "42", "SOURCE_SHA": SHA,
               "GATE_ENV": "ci", "GATE_EVIDENCE_ROOT": str(self.root),
               "GATE_DIRECTORY": str(self.checks)}
        result = subprocess.run(["bash", "infra/ci/record-check.sh", "failing",
                                 "bash", "-c", "exit 7"], env=env, capture_output=True, text=True)
        self.assertEqual(result.returncode, 7)
        evidence = json.loads((self.checks / "failing.json").read_text())
        self.assertEqual(evidence["check_result"], "FAIL")


if __name__ == "__main__":
    unittest.main()
