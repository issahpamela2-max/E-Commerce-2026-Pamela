<?php
require_once __DIR__ . '/../classes/StockClass.php';

/*
 * Stock: what is left of each product and option, the admin inventory and
 * low-stock list, and saving stock counts from the inventory page.
 * Pages and actions use this controller; only StockClass talks to the database.
 */
class StockController
{
    private $stock;

    public function __construct()
    {
        $this->stock = new StockClass();
    }

    /** Units left of one product option (size 0 = a product without options). */
    public function getAvailable($productId, $sizeId)
    {
        return $this->stock->getAvailable((int) $productId, (int) $sizeId);
    }

    /** Units left per option, as size_id => qty. */
    public function getSizeStock($productId)
    {
        return $this->stock->getSizeStock((int) $productId);
    }

    /** True when anything of the product is left (any option, or the product itself). */
    public function isInStock($productId, $hasOptions)
    {
        return $hasOptions
            ? array_sum($this->getSizeStock($productId)) > 0
            : $this->getAvailable($productId, 0) > 0;
    }

    public function getInventory()
    {
        return $this->stock->getInventory();
    }

    public function getLowStock()
    {
        return $this->stock->getLowStock(HM_LOW_STOCK);
    }

    /**
     * Saves stock counts from the inventory form: [productId => [sizeId => qty]].
     * Returns ['saved' => n, 'invalid' => n]; a count must be a whole number
     * from 0 to 100,000 for a stock line that still exists.
     */
    public function saveCounts(array $counts)
    {
        $saved = 0;
        $invalid = 0;

        foreach ($counts as $productId => $sizes) {
            if (!is_array($sizes)) {
                continue;
            }
            foreach ($sizes as $sizeId => $qty) {
                $qty = trim((string) $qty);
                if (!preg_match('/^\d{1,6}$/', $qty) || (int) $qty > 100000 || !$this->stock->stockLineExists((int) $productId, (int) $sizeId)) {
                    $invalid++;
                    continue;
                }
                if ($this->getAvailable($productId, $sizeId) !== (int) $qty) {
                    $this->stock->setStock((int) $productId, (int) $sizeId, (int) $qty);
                    $saved++;
                }
            }
        }

        return ['saved' => $saved, 'invalid' => $invalid];
    }
}
