<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CakeDesignerController extends Controller
{
    private function options(): array
    {
        return require app_path('Support/cake-designer.php');
    }

    // Choices with a fixed price, which can be ordered straight from the cart.
    private function pricedKeys(array $choices): array
    {
        return array_keys(array_filter($choices, fn ($choice) => empty($choice['quote_only'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $options = $this->options();

        $validated = $request->validate([
            'shape' => ['required', Rule::in(array_keys($options['shapes']))],
            'size' => ['required', Rule::in($this->pricedKeys($options['sizes']))],
            'tiers' => ['required', Rule::in(array_map('strval', array_keys($options['tiers'])))],
            'sponge' => ['required', Rule::in($this->pricedKeys($options['sponges']))],
            'frosting' => ['required', Rule::in(array_keys($options['frostings']))],
            'toppings' => ['nullable', 'array'],
            'toppings.*' => [Rule::in(array_keys($options['toppings']))],
            'message' => ['nullable', 'string', 'max:40'],
        ]);

        // Designed cakes are saved as the existing "Customized Cake" product.
        $product = Product::whereRaw('LOWER(name) = ?', ['customized cake'])->first();
        if (!$product || $product->availability_status === 'coming_soon') {
            return back()->withInput()->with('error', 'Designed cakes cannot be ordered right now. Please try again later.');
        }

        $toppings = array_values(array_unique($validated['toppings'] ?? []));
        $message = trim((string) ($validated['message'] ?? ''));

        // The price is always calculated here, never taken from the browser.
        $price = $options['shapes'][$validated['shape']]['price']
            + $options['sizes'][$validated['size']]['price']
            + $options['tiers'][$validated['tiers']]['price']
            + $options['sponges'][$validated['sponge']]['price'];
        foreach ($toppings as $topping) {
            $price += $options['toppings'][$topping]['price'];
        }

        $toppingNames = array_map(fn ($topping) => $options['toppings'][$topping]['label'], $toppings);
        $summary = $options['shapes'][$validated['shape']]['label']
            . ' · ' . $options['sizes'][$validated['size']]['label']
            . ' · ' . $options['tiers'][$validated['tiers']]['label']
            . ' · ' . $options['sponges'][$validated['sponge']]['label'] . ' sponge'
            . ' · ' . $options['frostings'][$validated['frosting']]['label'] . ' frosting'
            . ' · Toppings: ' . ($toppingNames ? implode(', ', $toppingNames) : 'None')
            . ' · Message: ' . ($message !== '' ? '"' . $message . '"' : 'None');

        $designKey = 'cake-' . Str::lower(Str::random(8));
        $request->session()->put('cake_designs.' . $designKey, [
            'summary' => $summary,
            'price' => $price,
        ]);

        $cart = $request->session()->get('cart', []);
        $cart[$product->product_id . ':' . $designKey] = 1;
        $request->session()->put('cart', $cart);

        return redirect()->route('cart')
            ->with('success', 'Your designed cake has been added to your cart!');
    }
}
