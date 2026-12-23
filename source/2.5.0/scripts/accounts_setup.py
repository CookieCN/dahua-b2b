"""Password-account first install; plaintext credentials stay in ignored delivery/."""
import json
import os
import secrets
import shutil
import subprocess
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PREFIX = '<?php exit; ?>\n'

def php_path():
    value = os.environ.get('OCPEPTIDE_PHP') or shutil.which('php')
    if value:
        return value
    candidate = ROOT/'.tools/php/php.exe'
    if candidate.is_file():
        return str(candidate)
    raise RuntimeError('PHP 8.2+ is required. Set OCPEPTIDE_PHP to its executable path.')

def password_hash(value):
    return subprocess.check_output([php_path(), '-r', 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);'], input=value.encode()).decode()

def default_settings():
    return {
        'site_name':'OCPEPTIDE',
        'title':'Premium Research Products',
        'body':'Factory direct supply with stable quality, COA available, and responsive support. Contact us on WhatsApp for product details, stock availability, and pricing.',
        'title_size':30,'title_weight':800,'body_size':16,'body_weight':400,
        'title_align':'left',
        'numbers':[],
        'message':"Hi, I'd like to check your US warehouse stock availability.",
        'button_text':'Contact us on WhatsApp',
        'footer_text':'OCPEPTIDE · Research Use Only',
        'product_details':'','head_code':'',
        'product_details_title':'Product Details',
        'button_id':'waButton','button_class':'','images':['/hero.webp'],'interval':5,
        'tiktok_pixel_id':'','tiktok_enabled':False,'tiktok_contact':True,
        'meta_pixel_id':'','meta_enabled':False,'meta_contact':True,
        'google_ads_id':'','google_ads_label':'','google_ads_enabled':False,'google_ads_contact':True,
    }

def initial_password(root=ROOT, *, required=False):
    configured=Path(root)/'delivery/credentials/initial-password.txt'
    password=os.environ.get('OCPEPTIDE_INITIAL_PASSWORD') or (configured.read_text(encoding='utf-8').strip() if configured.is_file() else '')
    if not password:
        if required:
            raise SystemExit('Missing initial-password.txt. Configure the installation password before packaging.')
        password=secrets.token_urlsafe(18)
    if not 8<=len(password.encode())<=72 or '\0' in password:
        raise ValueError('Initial password must be 8–72 bytes.')
    return password

def fresh_state(password, settings=None, assets=None):
    return {'schema_version':2,'version':1,
            'settings':{**default_settings(),**(settings or {})},'assets':list(assets or ['/hero.webp']),
            'users':[{'id':secrets.token_hex(12),'username':'admin','role':'super','enabled':True,
                      'password_hash':password_hash(password),'auth_version':1,'must_change_credentials':True,
                      'created_at':datetime.now(timezone.utc).isoformat(),'last_login':None}],
            'logs':[],'login_limits':{},'wa_next_index':0}

def prepare(root=ROOT):
    root=Path(root)
    data=root/'private/data'
    data.mkdir(parents=True,exist_ok=True)
    if (data/'state.php').exists():
        raise SystemExit('Already initialized. Existing account data and site settings were preserved.')
    delivery=root/'delivery/credentials'
    delivery.mkdir(parents=True,exist_ok=True)
    credential_file=delivery/'admin-credentials.txt'
    if credential_file.exists():
        raise SystemExit('Credential file exists. Refusing to overwrite it.')
    password=initial_password(root)
    state=fresh_state(password)
    configured=delivery/'initial-password.txt'
    if not configured.exists():
        with configured.open('x',encoding='utf-8',newline='\n') as f:
            f.write(password+'\n')
        configured.chmod(0o600)
    with (data/'state.php').open('x',encoding='utf-8',newline='\n') as f:
        f.write(PREFIX+json.dumps(state,ensure_ascii=False,indent=2))
    with credential_file.open('x',encoding='utf-8',newline='\n') as f:
        f.write('OCPEPTIDE 后台账号（仅本地保管，不要上传此文件）\n\n登录地址：https://你的域名/admin/\n账号：admin\n密码：'+password+'\n\n登录后可在“修改密码”中修改。旧 token 登录已停用。\n')
    (data/'state.php').chmod(0o600)
    credential_file.chmod(0o600)
    return {'username':'admin','password':password}

if __name__=='__main__':
    prepare()
    print('Initialized. Account credentials are in delivery/credentials/admin-credentials.txt (not printed).')
