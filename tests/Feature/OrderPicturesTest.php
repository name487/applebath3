<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPicturesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_the_picture_of_the_chosen_option_is_used(): void
    {
        $rio = Product::where('slug', 'rio')->sole();

        $this->assertSame('images/variations/rio-a1.jpg', $rio->pictureFor('Ivory, A1'));
        $this->assertSame('images/variations/rio-a.jpg', $rio->pictureFor('Plain Bathtub A'));
        $this->assertSame($rio->images[0], $rio->pictureFor('Ivory, A4'), 'A4 has no picture of its own');
        $this->assertSame($rio->images[0], $rio->pictureFor(''));
    }

    public function test_orders_show_the_chosen_option_picture_in_the_admin_panel_and_invoice(): void
    {
        $order = Order::factory()->create(['items' => [
            ['id' => 'rio', 'name' => 'Rio', 'options' => 'Ivory, A1', 'qty' => 1, 'price' => 100000, 'image' => 'images/avivo/rio.webp'],
            ['id' => 'gone', 'name' => 'Old tub', 'options' => '', 'qty' => 1, 'price' => 0, 'image' => 'images/avivo/opal.webp'],
        ]]);

        $this->assertSame(['images/variations/rio-a1.jpg', 'images/avivo/opal.webp'], $order->itemPictures());

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee('images/variations/rio-a1.jpg')
            ->assertSee('class="item-thumb"', false);

        $lines = Invoice::for($order)['lines'];
        $this->assertStringStartsWith('data:image/jpeg;base64,', $lines[0]['image']);
        $this->assertStringStartsWith('data:image/', $lines[1]['image']);

        $this->get(route('admin.orders.invoice', $order))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
