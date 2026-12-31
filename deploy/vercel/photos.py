"""Hosted-only changes to vehicles. Fail the build on an unfamiliar controller."""
import re


def once(source, start, end, replacement):
    if source.count(start) != 1:
        raise ValueError('Review vehicle upload logic: ' + start)
    i = source.index(start)
    j = source.index(end, i)
    return source[:i] + replacement + source[j:]


def persist(path, body):
    if path == 'customer/index.php':
        body = once(body, '$dir=__DIR__', '\n   }\n   if($id) run(', """
    need(is_uploaded_file($f['tmp_name']), 'Invalid upload.');
    $photo=bin2hex(random_bytes(24)).'.'.$ext;
    $pdo->beginTransaction();
    if($id) {
        $lock=rows('SELECT vehicle_photo FROM vehicles WHERE vehicle_id=? AND customer_id=? FOR UPDATE',[$id,$cid]);
        need(count($lock)===1,'Vehicle not found.');
        $oldPhoto=$lock[0]['vehicle_photo'];
    }
    run('INSERT INTO autoline_vehicle_files(filename,mime,photo) VALUES(?,?,?)',
        [$photo,$mime,file_get_contents($f['tmp_name'])]);""")
        body = once(body, '$newPhoto=null; if($oldPhoto', "\n   $page='vehicles';", """
   if($pdo->inTransaction()) {
       if($oldPhoto && $oldPhoto!==$photo) {
           run('DELETE FROM autoline_vehicle_files WHERE filename=? AND NOT EXISTS (SELECT 1 FROM vehicles WHERE vehicle_photo=?)',[$oldPhoto,$oldPhoto]);
       }
       $pdo->commit();
   }""")
        body = body.replace('if($newPhoto&&is_file($newPhoto))unlink($newPhoto);','')
        body = body.replace('$newPhoto=null;', '')
    elif path in {'admin/appointment_photo.php','mechanic/photo.php','customer/photo.php'}:
        if 'require_role(' not in body or 'preg_match(' not in body or body.count('$path=__DIR__') != 1:
            raise ValueError('Review photo access controls in ' + path)
        body = body.split('$path=__DIR__')[0] + 'hostedVehicleImage($name);\n'
    elif path == 'workshop.php':
        body, n = re.subn(r"\$path=__DIR__\.'/uploads/vehicles/'\.(\$\w+\['vehicle_photo'\]);[^{}]+;}",
                          r"hostedVehicleImage(\1);}", body)
        if n != 1:
            raise ValueError('Review workshop vehicle image handler')
    if 'uploads/' in body or 'move_uploaded_file(' in body:
        raise ValueError('Review local file storage in ' + path)
    return body.replace('5*1024*1024', '3*1024*1024').replace('5242880','3145728').replace('5 MB','3 MB')
