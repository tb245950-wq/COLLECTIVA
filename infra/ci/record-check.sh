#!/usr/bin/env bash
set -u
name="$1"
shift
root="${GATE_EVIDENCE_ROOT:-ci-evidence}"
mkdir -p "$root/logs"
log="$root/logs/${name}.log"
"$@" >"$log" 2>&1
status=$?
cat "$log"
result=PASS
reason=''
if [ "$status" -ne 0 ]; then
  result=FAIL
  reason="Command exited with status ${status}"
fi
record_status=0
python3 infra/ci/gate.py record \
  --run-id "${GATE_RUN_ID:-$GITHUB_RUN_ID}" --sha "${SOURCE_SHA:-$GITHUB_SHA}" --environment "${GATE_ENV:-ci}" \
  --directory "${GATE_DIRECTORY:-ci-evidence/checks}" --artifact-sha256 "${GATE_ARTIFACT_SHA256:-}" --name "$name" --result "$result" \
  --evidence "logs/${name}.log" --reason "$reason" || record_status=$?
if [ "$status" -ne 0 ]; then
  exit "$status"
fi
exit "$record_status"
