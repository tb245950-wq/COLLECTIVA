import json
import os
import pathlib
import subprocess
import sys
import tempfile
import unittest


class VerifyUpstreamCiTest(unittest.TestCase):
    def test_requires_scanned_image_evidence(self):
        names = ['docker_build', 'image_runtime', 'image_sbom', 'image_scan']
        sha = 'a' * 40
        record = {'approval_decision': 'CI_APPROVED', 'stage': 'ci', 'commit_sha': sha,
                  'workflow_run_id': '42', 'target_environment': 'ci', 'artifact_sha256': None,
                  'failure_reason': None, 'required_checks': names,
                  'checks': [{'check_name': n, 'check_result': 'PASS', 'commit_sha': sha,
                              'workflow_run_id': '42'} for n in names]}
        with tempfile.TemporaryDirectory() as directory:
            path = pathlib.Path(directory) / 'gate.json'
            env = {**os.environ, 'SOURCE_SHA': sha, 'SOURCE_RUN_ID': '42'}
            def verify():
                path.write_text(json.dumps(record))
                return subprocess.run([sys.executable, 'infra/ci/verify-upstream-ci.py', str(path)], env=env, capture_output=True)
            self.assertEqual(verify().returncode, 0)
            record['required_checks'] = names[:-1]
            self.assertNotEqual(verify().returncode, 0)
            record['required_checks'] = names
            record['checks'][-1]['check_result'] = 'FAIL'
            self.assertNotEqual(verify().returncode, 0)
