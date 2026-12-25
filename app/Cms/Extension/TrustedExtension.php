<?php
namespace App\Cms\Extension;
interface TrustedExtension {
 public function key():string;
 /** Return registered renderers keyed by stable name. These are trusted PHP code deployed by operator. */
 public function components():array;
}
