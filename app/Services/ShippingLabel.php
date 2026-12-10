<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorSVG;
use Symfony\Component\HttpFoundation\Response;

/**
 * A packed order's shipping label: a 4 × 6 inch PDF with the delivery address and a Code 128
 * barcode of the order ID, which the packing page's scan box reads back.
 *
 * Labels are kept on the local disk (storage/app/private), never in the public folder: they carry
 * customers' addresses.
 */
class ShippingLabel
{
    /**
     * 4 × 6 inches in PDF points (72 a inch): the usual courier label.
     *
     * @var array{0: int, 1: int, 2: int, 3: int}
     */
    private const PAPER = [0, 0, 288, 432];

    private const DISK = 'local';

    /**
     * The label as PDF bytes.
     */
    public function render(Order $order): string
    {
        return Pdf::loadView('labels.shipping', $this->data($order))
            ->setPaper(self::PAPER)
            ->output();
    }

    /**
     * Render the label and save it, replacing any earlier one. Returns its path on the disk.
     */
    public function store(Order $order): string
    {
        $path = "labels/order-{$order->id}.pdf";

        Storage::disk(self::DISK)->put($path, $this->render($order));

        return $path;
    }

    /**
     * The label, to open in the browser and print. Made again if the file has gone missing.
     */
    public function response(Order $order): Response
    {
        $disk = Storage::disk(self::DISK);

        if ($order->label_path === null || ! $disk->exists($order->label_path)) {
            $order->update(['label_path' => $this->store($order)]);
        }

        return $disk->response($order->label_path, "label-order-{$order->id}.pdf", [
            'Content-Type' => 'application/pdf',
        ], 'inline');
    }

    /**
     * What the label view shows.
     *
     * @return array<string, mixed>
     */
    public function data(Order $order): array
    {
        $order->loadMissing('packaging');

        $barcode = (new BarcodeGeneratorSVG)->getBarcode((string) $order->id, BarcodeGenerator::TYPE_CODE_128, 3, 90);

        return [
            'order' => $order,
            'sender' => config('app.name'),
            'addressLines' => $order->addressLines(),
            'barcode' => 'data:image/svg+xml;base64,'.base64_encode($barcode),
            'garments' => $order->units()->count(),
        ];
    }
}
