<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsPageView extends Model
{
    protected $fillable = ['path', 'route_name', 'article_id', 'page_id', 'campaign_id', 'outlet_id', 'referrer'];
}
