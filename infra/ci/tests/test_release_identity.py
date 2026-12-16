import hashlib
import importlib.util
import json
import pathlib
import tempfile
import unittest


spec = importlib.util.spec_from_file_location('release_identity', 'scripts/deployment/release_identity.py')
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)


class ReleaseIdentityTest(unittest.TestCase):
    def test_requires_trusted_digest_source_and_archive(self):
        with tempfile.TemporaryDirectory() as directory:
            root = pathlib.Path(directory)
            archive = root / 'release.tar.gz'
            archive.write_bytes(b'synthetic release')
            source = 'a' * 40
            image = 'ghcr.io/example/collectiva@sha256:' + 'b' * 64
            checksum = hashlib.sha256(archive.read_bytes()).hexdigest()
            manifest = root / 'manifest.json'
            manifest.write_text(json.dumps({'source_sha': source, 'application_image': image,
                                            'artifact': archive.name, 'artifact_sha256': checksum}))
            module.verify_release(manifest, archive, source, image, checksum)
            for wrong in ('ghcr.io/example/collectiva:latest', 'ghcr.io/example/collectiva@sha256:' + 'c' * 64):
                with self.subTest(image=wrong), self.assertRaises(ValueError):
                    module.verify_release(manifest, archive, source, wrong, checksum)
            archive.write_bytes(b'tampered')
            with self.assertRaisesRegex(ValueError, 'checksum mismatch'):
                module.verify_release(manifest, archive, source, image, checksum)
