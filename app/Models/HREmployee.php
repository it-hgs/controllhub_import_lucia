<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HREmployee extends Model
{
    protected $connection = 'mysql_hr';
    protected $table = 'Ms_User_Emp'; // Placeholder, user to confirm
    // protected $primaryKey = 'id'; // Placeholder

    protected $fillable = [
        'Email',
        'Emp_Name',
    ];

    public $timestamps = false; // Assuming external DB might not have timestamps
}
