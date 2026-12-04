<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $fillable = [
        'name',
        'email',
        'contact_number',
        'subject',
        'message',
        'parent_id',
        'status',
        'source',
        'follow_up_date',
        'trial_date',
        'converted_user_id',
    ];

    public static array $statuses = [
        'new' => 'New Enquiry',
        'follow_up' => 'Follow-up Scheduled',
        'trial_booked' => 'Trial Booked',
        'converted' => 'Converted to Member',
        'lost' => 'Closed / Lost',
    ];

    public function convertedUser()
    {
        return $this->belongsTo(User::class, 'converted_user_id');
    }
}
