<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; class FnbCategory extends Model { protected $fillable = ['nama_kategori']; public function products() { return $this->hasMany(FnbProduct::class, 'category_id'); } }