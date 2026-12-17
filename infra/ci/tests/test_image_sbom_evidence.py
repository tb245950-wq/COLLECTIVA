import hashlib
import json
import pathlib
import subprocess
import sys
import tempfile
import unittest


class ImageSbomEvidenceTest(unittest.TestCase):
    def test_rejects_missing_tampered_and_invalid_image_sbom(self):
        validator = pathlib.Path('infra/ci/validate-release-evidence.py').resolve()
        for state in ('missing', 'tampered', 'invalid'):
            with self.subTest(state=state), tempfile.TemporaryDirectory() as directory:
                root = pathlib.Path(directory)
                (root / 'sbom.cdx.json').write_text('{}')
                content = b'{}'
                manifest = {'image_sbom': 'image-sbom.cdx.json', 'image_sbom_sha256': hashlib.sha256(content).hexdigest()}
                (root / 'manifest.json').write_text(json.dumps(manifest))
                if state != 'missing':
                    (root / 'image-sbom.cdx.json').write_bytes(b'changed' if state == 'tampered' else content)
                result = subprocess.run([sys.executable, str(validator), str(root)], capture_output=True, text=True)
                self.assertNotEqual(result.returncode, 0)
                self.assertIn({'missing': 'missing', 'tampered': 'checksum mismatch', 'invalid': 'Invalid image SBOM'}[state], result.stderr)
