"""Match release bytes to independently trusted immutable identifiers."""

import hashlib
import json
import os
import re
import stat


def verify_release(manifest_path, archive_path, source_sha, image, archive_sha256):
    if not re.fullmatch(r'[0-9a-f]{40}', source_sha):
        raise ValueError('Invalid trusted source SHA')
    if not re.fullmatch(r'ghcr\.io(?:/[a-z0-9_.-]+){2,}@sha256:[0-9a-f]{64}', image):
        raise ValueError('Invalid immutable image reference')
    if not re.fullmatch(r'[0-9a-f]{64}', archive_sha256):
        raise ValueError('Invalid trusted archive checksum')
    with open(manifest_path, 'rb') as handle:
        manifest = json.load(handle)
    if (manifest.get('source_sha') != source_sha or manifest.get('application_image') != image
            or manifest.get('artifact_sha256') != archive_sha256
            or manifest.get('artifact') != os.path.basename(archive_path)):
        raise ValueError('Release manifest does not match trusted identifiers')
    fd = os.open(archive_path, os.O_RDONLY | os.O_NOFOLLOW | os.O_CLOEXEC | os.O_NONBLOCK)
    with os.fdopen(fd, 'rb') as archive:
        if not stat.S_ISREG(os.fstat(archive.fileno()).st_mode):
            raise ValueError('Release archive must be a regular file')
        if hashlib.file_digest(archive, 'sha256').hexdigest() != archive_sha256:
            raise ValueError('Release archive checksum mismatch')
    return manifest
