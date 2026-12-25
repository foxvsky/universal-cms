<?php
namespace App\Cms\Operations;
use App\Models\{Media,MediaVariant};
use Illuminate\Support\Facades\{DB,Storage};
use Symfony\Component\Process\Process;
final class BackupService {
 private function root():string{return storage_path('app/private/cms-backups');}
 public function create():string {
    $conn=config('database.default');
    $db=config('database.connections.'.$conn);
    if(($db['driver']??'')!=='mysql')throw new \RuntimeException('MySQL backup adapter only');
    $name=now()->format('Ymd-His').'-'.bin2hex(random_bytes(6));$root=$this->root().'/'.$name;
    if(!mkdir($root,0700,true))throw new \RuntimeException('Cannot create backup');
    chmod($root,0700);
    $file=$root.'/database.sql';
    $args=['mysqldump','--single-transaction','--no-tablespaces','--quick','--host='.$db['host'],'--port='.$db['port'],'--user='.$db['username'],'--result-file='.$file,'--',$db['database']];
    $process=new Process($args,null,['MYSQL_PWD'=>(string)$db['password']]);$process->setTimeout(600);$process->run();
    if(!$process->isSuccessful()||!is_file($file))throw new \RuntimeException('Dump failed; incomplete directory retained, no manifest.');
    chmod($file,0600);$manifest=['schema'=>1,'created_at'=>now()->toIso8601String(),'files'=>['database.sql'=>hash_file('sha256',$file)]];
    foreach(Media::cursor() as $media){
        $paths=[$media->path,...MediaVariant::where('media_id',$media->id)->pluck('path')->all()];
        foreach($paths as $path){
            if(!in_array($media->disk,['local','s3'],true)||!preg_match('~^(?:media|private-media)/[a-zA-Z0-9/_\.-]+$~D',$path)||str_contains($path,'..'))throw new \RuntimeException('Unsafe stored object path');
            $rel='objects/'.$media->disk.'/'.$path;$dest=$root.'/'.$rel;
            if(!is_dir(dirname($dest)))mkdir(dirname($dest),0700,true);
            $input=Storage::disk($media->disk)->readStream($path);$output=fopen($dest,'xb');
            if(!is_resource($input)||!is_resource($output))throw new \RuntimeException('Object backup failed');
            try{if(stream_copy_to_stream($input,$output)===false)throw new \RuntimeException('Object copy failed');}finally{fclose($input);fclose($output);}
            chmod($dest,0600);$manifest['files'][$rel]=hash_file('sha256',$dest);
        }
    }
    file_put_contents($root.'/manifest.json',json_encode($manifest,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT),LOCK_EX);chmod($root.'/manifest.json',0600);
    $this->verify($name);return $name;
 }
 public function verify(string $name):void {
    if(!preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{12}$/D',$name))throw new \RuntimeException('Invalid backup name');
    $root=$this->root().'/'.$name;$manifest=json_decode(file_get_contents($root.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
    if(empty($manifest['files']['database.sql']))throw new \RuntimeException('Missing dump checksum');
    foreach($manifest['files'] as $path=>$hash){
        if(!preg_match('~^(?:database\.sql|objects/(?:local|s3)/(?:media|private-media)/[a-zA-Z0-9/_\.-]+)$~D',$path)||str_contains($path,'..'))throw new \RuntimeException('Unsafe manifest path');
        $full=realpath($root.'/'.$path);if(!$full||!str_starts_with($full,realpath($root).DIRECTORY_SEPARATOR)||!hash_equals($hash,hash_file('sha256',$full)))throw new \RuntimeException('Checksum mismatch');
    }
 }
}
