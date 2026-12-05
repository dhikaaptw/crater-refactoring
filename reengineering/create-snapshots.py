from pathlib import Path
import io,re,shutil,subprocess,tarfile
root=Path(__file__).resolve().parent.parent
if not (root/'vendor/autoload.php').exists() or not (root/'.env').exists():
    raise SystemExit('Siapkan composer install dan .env di root repository terlebih dahulu.')
versions=[('before','05d5ce26','before',8101),('after-refactoring','21c4d929','refactor',8102),('after-reengineering','21c4d929','after',8103)]
for name,revision,database,port in versions:
    target=root/'comparison'/name
    if target.exists():
        print(f'{name}: folder sudah ada, tidak ditimpa.');continue
    target.mkdir(parents=True)
    archive=subprocess.check_output(['git','archive',revision],cwd=root)
    with tarfile.open(fileobj=io.BytesIO(archive)) as files:files.extractall(target)
    shutil.copytree(root/'vendor',target/'vendor',symlinks=True)
    if name=='after-reengineering':
        for path in ['app/Models/Invoice.php','app/Services/InvoiceWorkflowService.php']:
            shutil.copyfile(root/path,target/path)
    if name!='before':
        (target/'public/fonts').mkdir(exist_ok=True)
        for font in (target/'public/build/fonts').glob('Poppins-*.ttf'):
            shutil.copyfile(font,target/'public/fonts'/font.name)
    for path in ['storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','storage/app/public','bootstrap/cache']:
        (target/path).mkdir(parents=True,exist_ok=True)
    environment=(root/'.env').read_text()
    values={'DB_DATABASE':'crater_re_'+database,'APP_URL':f'http://127.0.0.1:{port}','SANCTUM_STATEFUL_DOMAINS':f'127.0.0.1:{port}','SESSION_DOMAIN':'127.0.0.1','SESSION_COOKIE':'crater_comparison_session','MAIL_DRIVER':'log'}
    for key,value in values.items():
        if re.search('^'+key+'=',environment,re.M):
            environment=re.sub('^'+key+'=.*$',lambda m:key+'='+value,environment,flags=re.M)
        else:environment+='\n'+key+'='+value+'\n'
    (target/'.env').write_text(environment)
    print(f'{name}: siap.')
