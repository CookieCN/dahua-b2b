"""Compatibility entry point for first-install account initialization."""
import importlib.util
from pathlib import Path
_spec = importlib.util.spec_from_file_location("accounts_setup", Path(__file__).with_name("accounts_setup.py"))
_module = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(_module)
prepare = _module.prepare
ROOT = _module.ROOT
PREFIX = _module.PREFIX
if __name__ == "__main__":
    prepare()
    print("Initialized. Credentials: delivery/credentials/admin-credentials.txt (not printed).")
