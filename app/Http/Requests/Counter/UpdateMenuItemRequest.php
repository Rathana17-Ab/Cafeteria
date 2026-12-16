<?php

namespace App\Http\Requests\Counter;

class UpdateMenuItemRequest extends StoreMenuItemRequest
{
    // Same fields as create; the controller separately checks the item belongs
    // to this counter before writing.
}
