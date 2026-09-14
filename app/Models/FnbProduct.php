<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; class FnbProduct extends Model { protected $fillable = ['category_id', 'kode_produk', 'nama_produk', 'harga_jual', 'stok', 'status']; public function category() { return $this->belongsTo(FnbCategory::class, 'category_id'); } }