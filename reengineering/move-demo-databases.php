<?php
// Jalankan dengan sudo: autentikasi root MariaDB memakai socket lokal.
// Menyalin dataset demo. Tabel sumber dan database aplikasi lama tidak dihapus.
$pdo = new PDO('mysql:unix_socket=/opt/local/var/run/mariadb-10.11/mysqld.sock;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$source='crater_local';
$tables=$pdo->query("SHOW TABLES FROM `$source`")->fetchAll(PDO::FETCH_COLUMN);
$targets=['b_'=>'crater_re_before','f_'=>'crater_re_refactor','e_'=>'crater_re_after','r_'=>'crater_re_test'];
foreach($targets as $prefix=>$target) {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$target` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $count=count($pdo->query("SHOW TABLES FROM `$target`")->fetchAll());
    if($count>0) { fwrite(STDERR,"$target sudah berisi tabel; tidak ditimpa.\n"); continue; }
    $selected=array_values(array_filter($tables,fn($t)=>strpos($t,$prefix)===0));
    if(!$selected) throw new RuntimeException("Dataset $prefix tidak ditemukan");
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    try {
        $pdo->exec("USE `$target`");
        foreach($selected as $table) {
            $definition=$pdo->query("SHOW CREATE TABLE `$source`.`$table`")->fetch(PDO::FETCH_NUM)[1];
            $definition=preg_replace('/`'.preg_quote($prefix,'/').'([^`]+)`/','`$1`',$definition);
            $pdo->exec($definition);
        }
        foreach($selected as $table) {
            $name=substr($table,strlen($prefix));
            $rows=$pdo->query("SELECT * FROM `$source`.`$table`");
            $insert=null;
            while($row=$rows->fetch(PDO::FETCH_ASSOC)) {
                if(!$insert) {
                    $columns=implode(',',array_map(fn($c)=>'`'.str_replace('`','``',$c).'`',array_keys($row)));
                    $marks=implode(',',array_fill(0,count($row),'?'));
                    $insert=$pdo->prepare("INSERT INTO `$target`.`$name` ($columns) VALUES ($marks)");
                }
                $insert->execute(array_values($row));
            }
        }
    } finally { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
    $pdo->exec("GRANT ALL PRIVILEGES ON `$target`.* TO 'crater'@'localhost'");
    echo "$target: ".count($selected)." tabel berhasil disalin.\n";
}
echo "Selesai. Refresh browser ketiga versi.\n";
