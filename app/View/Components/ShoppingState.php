<?php

namespace App\View\Components;

use App\Models\ShoppingCart;
use Illuminate\Http\Request;
use Illuminate\View\Component;

class ShoppingState extends Component
{
    public array $shopping;

    public function __construct(Request $request)
    {
        $this->shopping = ShoppingCart::stateFor($request);
    }

    public function render()
    {
        return view('components.shopping-state');
    }
}
