<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class Attachment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'organization_id', 'attachable_type', 'attachable_id',
        'uploaded_by', 'file_path', 'original_name', 'mime_type', 'file_size', 'label',
    ];

    public function attachable()
    {
        return $this->morphTo();
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
