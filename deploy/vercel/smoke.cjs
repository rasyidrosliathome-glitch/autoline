const {mkdtempSync,copyFileSync,readFileSync,writeFileSync,rmSync,cpSync}=require('node:fs'),path=require('node:path'),{execFileSync}=require('node:child_process'),{randomBytes}=require('node:crypto'),{createServer}=require('node:http'),assert=require('node:assert/strict');
// Linux x64. Use a disposable copy, one native CGI process per request and synthetic records only.
const root=path.resolve(__dirname,'../..');
const base=path.join(root,'.vercel/output/functions/autoline-runtime.func');
const binary=path.dirname(require.resolve(Object.keys(require('./package.json').dependencies)[0]+'/package.json'))+'/native';
const temp=mkdtempSync(path.join(require('node:os').tmpdir(),'autoline-check-'));
const key=randomBytes(23).toString('hex');
const pass=randomBytes(22).toString('hex');
const host='demo.invalid';
const php=cmd=>execFileSync(binary+'/php/php',[
  '-n','-d','extension_dir='+binary+'/php/modules','-d','extension=pdo','-d','extension=pdo_sqlite','-r',cmd
],{encoding:'utf8',env:{LD_LIBRARY_PATH:binary+'/lib',TEST_PASS:pass,TEST_DIR:temp}});
const settings={VERCEL_ENV:'production',AUTOLINE_ENABLED:'1',AUTOLINE_DEMO_KEY:key,DB_HOST:'db.invalid',DB_PORT:'4000',DB_NAME:'test_fixture',DB_USER:'fixture',DB_PASSWORD:pass};
const headers={host,authorization:'Basic '+Buffer.from('demo:'+key).toString('base64')};
const envPath=path.join(temp,'app/config/database.php');
async function test() {
 cpSync(base,temp,{recursive:true});
 for(const f of require('node:fs').readdirSync(temp+'/app',{recursive:true}).filter(n=>n.endsWith('.php'))){
   execFileSync(binary+'/php/php',['-n','-l',temp+'/app/'+f],{env:{LD_LIBRARY_PATH:binary+'/lib'}});
 }
 console.log('PASS: packaged PHP syntax');
 const handler=require(temp+'/gateway.cjs');
 const server=createServer((req,res)=>{req.headers.host=host;return handler(req,res)});
 await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
 const call=async(url,options={})=>{
   let r=await fetch('http://127.0.0.1:'+server.address().port+url,{redirect:'manual',...options,headers:{...headers,...options.headers}});
   const data=Buffer.from(await r.arrayBuffer());let html=data.toString();
   return {data,status:r.status, body:html, cookie:r.headers.getSetCookie()[0]?.split(';')[0], secure:/; secure/i.test(r.headers.get('set-cookie')||''),location:r.headers.get('location')};
 };
 try{
   for(const k of Object.keys(settings))delete process.env[k];
   assert.equal((await call('/')).status,503);
   Object.assign(process.env,settings);
   assert.equal((await call('/',{headers:{authorization:''}})).status,401);
   for(const p of ['/php.ini','/config/database.php','/scripts/create_admin.php','/.env','/admin/management.php','/includes/auth.php','/auth/login.php/abc','/database/schema.sql','/autoline-runtime'])assert.equal((await call(p)).status,404,p);
   console.log('PASS: disabled build, demo gate and private paths');
   const home=await call('/');
   assert.ok(!home.body.includes(key));
   assert.equal(home.status,200);assert.ok(home.body.includes('Autoline') && !home.body.includes('<?php'));
   assert.equal((await call('/auth/login.php?x=1',{method:'POST',headers:{origin:'https://another.invalid'}})).status,403);
   assert.equal((await call('/customer/index.php',{method:'POST',body:Buffer.alloc(4194305)})).status,413);
   assert.equal((await call('/contact.php',{method:'POST'})).status,403);
   copyFileSync(binary+'/php/modules/pdo_sqlite.so',temp+'/modules/pdo_sqlite.so');
   require('node:fs').appendFileSync(temp+'/php.ini','\nextension=pdo_sqlite\nsession.gc_probability=0\n');
   const pre=readFileSync(envPath,'utf8');
   writeFileSync(envPath,pre.slice(0,pre.indexOf('$host ='))+
     "return new PDO('sqlite:'.dirname(__DIR__,2).'/test.sqlite',null,null,[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);"+
     "\n}}\n"+pre.slice(pre.indexOf('require_once')));
   php(`$pdo=new PDO('sqlite:'.getenv('TEST_DIR').'/test.sqlite'); $pdo->exec("PRAGMA journal_mode=WAL; CREATE TABLE autoline_sessions(sid TEXT PRIMARY KEY,payload BLOB,expires_at INT); CREATE TABLE customers(user_id INTEGER, customer_id INT);INSERT INTO customers VALUES(1,1);
CREATE TABLE vehicles(vehicle_id INTEGER PRIMARY KEY AUTOINCREMENT,customer_id INT,plate_number TEXT,brand TEXT,model TEXT,manufacture_year INT,mileage INT,vehicle_photo TEXT);
CREATE TABLE autoline_vehicle_files(filename TEXT PRIMARY KEY,mime TEXT,photo BLOB);
CREATE TABLE users(user_id INTEGER PRIMARY KEY,email TEXT,full_name TEXT,password_hash TEXT,account_status TEXT); CREATE TABLE roles(role_id INTEGER,role_name TEXT);CREATE TABLE user_roles(user_id INTEGER,role_id INTEGER);");
    foreach(["customer","admin","inventory","mechanic"] as $i=>$r){ $n=1+$i;$pdo->prepare("INSERT INTO users VALUES(?,?,?,?,?)")->execute([$n,$r."@example.invalid","Test",password_hash(getenv('TEST_PASS'),PASSWORD_DEFAULT,["cost"=>5]),"active"]);$pdo->prepare("INSERT INTO roles VALUES(?,?)")->execute([$n,$r]);$pdo->prepare("INSERT INTO user_roles VALUES(?,?)")->execute([$n,$n]); }`);
   for (const role of ['customer','admin','inventory','mechanic']){
    const login=await call('/auth/login.php?source=demo');
    const csrf=login.body.match(/name="csrf" value="([a-f0-9]{64})"/)?.[1];
    assert.equal(login.status,200);
    assert.ok(login.cookie && csrf && login.secure);
    const form=(valid)=>({method:'POST',headers:{cookie:login.cookie,'content-type':'application/x-www-form-urlencoded'},body:new URLSearchParams({csrf:valid?csrf:'bad',email:role+'@example.invalid',password:pass}).toString()});
    assert.equal((await call('/auth/login.php',form(false))).status,403);
    const auth=await call('/auth/login.php',form(true));
    assert.equal(auth.status,302);assert.equal(auth.location,'/auth/portal.php');assert.ok(auth.cookie && auth.cookie!==login.cookie);
    const portal=await call(auth.location,{headers:{cookie:auth.cookie}});
    assert.equal(portal.location,'/'+role+'/index.php');
    assert.equal((await call('/auth/portal.php',{headers:{cookie:login.cookie}})).location,'/auth/login.php');
    assert.equal((await call(role==='customer'?'/admin/index.php':'/customer/index.php',{headers:{cookie:auth.cookie}})).status,403);

    if(role==='customer') {
      const h={cookie:auth.cookie};
      // Return the same token as the dashboard would, without running MySQL reporting SQL on SQLite.
      const fixture=temp+'/app/customer/index.php';
      const original=readFileSync(fixture);
      writeFileSync(fixture,"<?php require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/auth.php'; require_role('customer');echo csrf();");
      const token=await call('/customer/index.php',{headers:h});
      writeFileSync(fixture,original);
      assert.equal(token.status,200); assert.equal(token.body.length,64);
      const png=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2t4cAAAAASUVORK5CYII=','base64');
      const upload=new FormData();
      for(const [key,value] of Object.entries({action:'vehicle',csrf:token.body,plate:'TEST 42',brand:'Test',model:'Test',year:'2024',mileage:'100'}))upload.set(key,value);
      upload.set('photo',new Blob([png],{type:'image/png'}),'test.png');
      const saved=await call('/customer/index.php?page=vehicles',{method:'POST',headers:h,body:upload});
      console.log("save",saved.status,saved.location);assert.equal(saved.status,302);assert.match(saved.location,/vehicles/);
      const downloaded=await call('/customer/photo.php?id=1',{headers:h});
      assert.equal(downloaded.status,200);
      assert.equal(downloaded.data.equals(png),true);
      php(`$p=new PDO('sqlite:'.getenv('TEST_DIR').'/test.sqlite'); $p->exec("INSERT INTO customers VALUES(10,10); INSERT INTO vehicles(customer_id,vehicle_photo) SELECT 10,vehicle_photo FROM vehicles WHERE vehicle_id=1;");`);
      assert.equal((await call('/customer/photo.php?id=2',{headers:h})).status,404);
      const logout=await call('/auth/logout.php',{method:'POST',headers:{...h,'content-type':'application/x-www-form-urlencoded'},body:'csrf='+token.body});
      assert.equal(logout.status,302);
      assert.equal((await call('/auth/portal.php',{headers:h})).location,'/auth/login.php');
      console.log('PASS: vehicle PNG persisted across workers, other-owner denial, logout revocation');
    }
    console.log('PASS role',role,'CSRF, cookie rotation, portal redirect, cross-role check');
   }
 }finally{server.closeAllConnections();server.close()}
}
test().catch(()=>{console.error('Smoke test failed. No request or record data logged.');process.exitCode=1;})
  .finally(()=>rmSync(temp,{recursive:true,force:true}));
