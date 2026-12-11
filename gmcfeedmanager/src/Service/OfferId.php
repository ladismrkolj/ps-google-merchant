<?php

declare(strict_types=1);

namespace GmcFeedManager\Service;

use Db;

/**
 * The single place that defines a feed item's id (g:id / Content API offerId).
 *
 * The id is the shop reference, so it equals the item_id that the
 * ps_ga4_datalayer module sends to GA4 and Google Ads (product reference, or
 * the variant's own reference). That keeps analytics, remarketing and Merchant
 * Center on the same identifier and lets item reports be joined with the feed.
 *
 *   simple product            -> product reference
 *   variant with a reference  -> variant reference
 *   variant without one       -> "<product reference>-<id_product_attribute>"
 *   product without reference -> the numeric id_product (variant: "<id_product>-<id_product_attribute>")
 *
 * Feeds written by 1.0.x used "<id_product>" / "<id_product>_<id_product_attribute>";
 * resolve() still understands them so existing checkout links keep working.
 */
final class OfferId
{
    public static function build(int $idProduct, string $productReference, int $idProductAttribute = 0, string $variantReference = ''): string
    {
        $productReference = trim($productReference);
        $variantReference = trim($variantReference);
        $base = $productReference !== '' ? $productReference : (string) $idProduct;

        if ($idProductAttribute <= 0) {
            return $base;
        }

        return $variantReference !== '' && !isset(self::ambiguousReferences()[$variantReference]) ? $variantReference : $base . '-' . $idProductAttribute;
    }

    /**
     * Variant references that cannot identify a variant on their own: shared by several variants, or equal to a
     * product reference (PrestaShop's demo data does this). Using them would give two feed items the same id.
     *
     * @return array<string, true>
     */
    private static function ambiguousReferences(): array
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            $p = _DB_PREFIX_;
            $rows = Db::getInstance()->executeS(
                "SELECT reference FROM `{$p}product_attribute` WHERE reference <> '' GROUP BY reference HAVING COUNT(*) > 1
                 UNION SELECT pa.reference FROM `{$p}product_attribute` pa JOIN `{$p}product` pr ON pr.reference = pa.reference WHERE pa.reference <> ''"
            ) ?: [];
            foreach ($rows as $row) {
                $cache[(string) $row['reference']] = true;
            }
        }

        return $cache;
    }

    /**
     * Reverse of build(): offer id -> [id_product, id_product_attribute], [0, 0] when unknown.
     *
     * @return array{0: int, 1: int}
     */
    public static function resolve(string $offerId): array
    {
        $offerId = trim($offerId);
        if ($offerId === '') {
            return [0, 0];
        }
        $db = Db::getInstance();
        $escaped = pSQL($offerId);

        $row = $db->getRow('SELECT id_product, id_product_attribute FROM `' . _DB_PREFIX_ . 'product_attribute` WHERE reference = \'' . $escaped . '\'');
        if (is_array($row) && $row !== [] && !isset(self::ambiguousReferences()[$offerId])) {
            return [(int) $row['id_product'], (int) $row['id_product_attribute']];
        }

        $idProduct = (int) $db->getValue('SELECT id_product FROM `' . _DB_PREFIX_ . 'product` WHERE reference = \'' . $escaped . '\'');
        if ($idProduct > 0) {
            return [$idProduct, 0];
        }

        // "<product reference or id>-<id_product_attribute>" for variants without a reference of their own.
        if (preg_match('/^(.+)-(\d+)$/', $offerId, $m) === 1) {
            $idAttribute = (int) $m[2];
            $idProduct = ctype_digit($m[1])
                ? (int) $m[1]
                : (int) $db->getValue('SELECT id_product FROM `' . _DB_PREFIX_ . 'product` WHERE reference = \'' . pSQL($m[1]) . '\'');
            if ($idProduct > 0 && (int) $db->getValue('SELECT id_product_attribute FROM `' . _DB_PREFIX_ . 'product_attribute` WHERE id_product_attribute = ' . $idAttribute . ' AND id_product = ' . $idProduct) > 0) {
                return [$idProduct, $idAttribute];
            }
        }

        // Ids written by module 1.0.x: "<id_product>" or "<id_product>_<id_product_attribute>".
        if (preg_match('/^(\d+)(?:_(\d+))?$/', $offerId, $m) === 1) {
            return [(int) $m[1], isset($m[2]) ? (int) $m[2] : 0];
        }

        return [0, 0];
    }
}
