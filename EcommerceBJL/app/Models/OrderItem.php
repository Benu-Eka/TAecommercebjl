<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $table = 'order_items';
    protected $primaryKey = 'id';

    protected $fillable = [
        'order_id',
        'kode_barang',
        'nama_barang_snapshot',
        'harga_snapshot',
        'foto_snapshot',
        'satuan_snapshot',
        'quantity',
        // Keep old fields for compatibility if needed, but snapshots are preferred now
        'nama_barang',
        'harga_satuan',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode_barang');
    }
}
