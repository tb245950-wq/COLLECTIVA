import pathlib
import subprocess
import sys
import tempfile
import unittest


class RenderReleaseComposeTest(unittest.TestCase):
    def test_canonical_compose_renders_immutable_image_without_build(self):
        with tempfile.TemporaryDirectory() as directory:
            output = pathlib.Path(directory) / 'compose.yaml'
            image = 'ghcr.io/example/collectiva@sha256:' + 'a' * 64
            subprocess.run([sys.executable, 'infra/ci/render-release-compose.py', 'compose.yaml', str(output), image], check=True, capture_output=True)
            rendered = output.read_text()
            self.assertIn('image: ' + image, rendered)
            self.assertNotIn('    build:', rendered)
