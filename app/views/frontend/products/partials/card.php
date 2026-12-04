<?php
$p = $p ?? [];
$images = is_array($p['images'] ?? null) ? $p['images'] : [];
$imgUrl = ProductViewHelper::thumbUrl($p);

$specs = is_array($p['specs'] ?? null) ? $p['specs'] : [];
$rangeText = function_exists('extractRangeText')
  ? extractRangeText($specs)
  : (isset($specs['range']) && $specs['range'] !== '' ? (string)$specs['range'] : 'N/A');
$wishlistIds = is_array($wishlistIds ?? null) ? $wishlistIds : [];
$productIdStr = trim((string)($p['product_id'] ?? $p['id'] ?? ''));
$isWishlisted = $productIdStr !== '' && in_array($productIdStr, $wishlistIds, true);

$categoryText = (string)($p['category_name'] ?? ($specs['category'] ?? 'VinFast'));
if ($categoryText === '') {
  $categoryText = 'VinFast';
}

// Phụ kiện: badge góc ảnh hiện số phiên bản thay cho quãng đường
$isAccessory = !empty($p['is_accessory']);
$priceText = number_format((float)($p['price'] ?? 0), 0, ',', '.') . ' VND';
if ($isAccessory) {
  $categoryText = (string)($p['category_label'] ?? 'Phụ kiện');
  $variantCount = count(array_filter((array)($p['variants'] ?? []), static fn($v) => !empty($v['isActive'])));
  $rangeText = $variantCount > 1 ? $variantCount . ' phiên bản' : 'Phụ kiện';
}
?>
<div class="reveal-on-scroll <?= $delayClass ?? '' ?>">
    <div class="relative h-full bg-white rounded-md border border-gray-100 overflow-hidden hover:shadow-lg transition-all duration-300 group">
      <?php if ($productIdStr !== ''): ?>
        <button
          type="button"
          class="vf-wishlist-btn absolute top-3 left-3 z-10 inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-slate-400 shadow-sm border border-slate-200/80 hover:text-red-500 transition<?= $isWishlisted ? ' is-active' : '' ?>"
          data-wishlist-product="<?= htmlspecialchars($productIdStr) ?>"
          data-wishlist-variant=""
          data-wishlist-url="<?= BASE_URL ?>wishlist/toggle"
          aria-pressed="<?= $isWishlisted ? 'true' : 'false' ?>"
          aria-label="<?= $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
          <i data-heart-icon class="<?= $isWishlisted ? 'fa-solid' : 'fa-regular' ?> fa-heart text-sm"></i>
        </button>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>products/detail/<?= (int)($p['id'] ?? 0) ?>" class="block h-full">
        <div class="relative h-44 bg-slate-50 flex items-center justify-center p-2">
          <span class="absolute top-3 right-3 bg-white/80 backdrop-blur-sm text-slate-700 px-1.5 py-0.5 rounded border border-slate-200 text-[9px] font-semibold">
            <?= htmlspecialchars($rangeText) ?>
          </span>

          <img src="<?= htmlspecialchars($imgUrl) ?>" class="h-full w-full object-contain group-hover:scale-105 transition-transform duration-300">
        </div>

        <div class="p-4">
          <?php
          $name = (string)($p['name'] ?? '');
          if (function_exists('mb_strlen')) {
            $displayName = mb_strlen($name, 'UTF-8') > 40 ? mb_substr($name, 0, 40, 'UTF-8') . '...' : $name;
          } else {
            $displayName = strlen($name) > 40 ? substr($name, 0, 40) . '...' : $name;
          }
          ?>
          <h4 class="text-slate-900 mb-0.5 text-[14px] font-bold" title="<?= htmlspecialchars($name) ?>" style="max-width:100%;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($displayName) ?></h4>
          <p class="text-slate-400 mb-1.5 text-[11px]"><?= htmlspecialchars($categoryText) ?></p>
          <p class="text-vfGold mt-2 mb-2 text-[15px] font-bold"><?= $isAccessory && count((array)($p['variants'] ?? [])) > 1 ? 'Từ ' : '' ?><?= $priceText ?></p>
        </div>
      </a>
    </div>
</div>
