<?php
$barcodeMode = $barcodeMode ?? 'generate';
$barcodeInput = htmlspecialchars((string)($item['barcode'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<tr>
    <td class="input"><label>Barcode:</label></td>
    <td colspan="3">
        <label><input type="radio" name="barcode_mode" value="generate" onchange="barcodeSelection()" <?= $barcodeMode === 'generate' ? 'checked' : '' ?>> Generieren</label>
        <label><input type="radio" name="barcode_mode" value="scan" onchange="barcodeSelection()" <?= $barcodeMode === 'scan' ? 'checked' : '' ?>> Bestehenden EAN-13 scannen</label>
        <input type="text" id="barcode_input" name="barcode" inputmode="numeric" pattern="[0-9]{13}" maxlength="13" value="<?= $barcodeInput ?>" placeholder="13-stelliger EAN-13" oninput="add('barcode')">
    </td>
</tr>
<script>
function barcodeSelection() {
    const scan = document.querySelector('input[name="barcode_mode"]:checked').value === 'scan';
    const input = document.getElementById('barcode_input');
    input.disabled = !scan;
    input.required = scan;
    add('barcode_mode');
    if (scan) add('barcode');
}
barcodeSelection();
</script>
