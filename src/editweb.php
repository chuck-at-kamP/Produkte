
<form method="post" id="edit-form" action="<?php echo $action;?>" onSubmit="beforeSubmit()" enctype="multipart/form-data">
   	<input type="hidden" id="action" name="action" value="<?php echo $action; ?>">
   	<input type="hidden" id="id" name="id" value="<?php echo $item['id']; ?>">
<table class="edit">

<!-- ===== Category and Subcategory ===== -->
	<tr><?php foreach($enum_cat as $cat) { ?>
	    <td class="input"><label><?php echo ucfirst($cat); echo " * "; ?>
		<td><select id="<?php echo $cat; ?>" name="<?php echo $cat; ?>"
			<?php 
				if($cat === 'category') echo "onchange=\"addSubmit('$cat',this);\" required";
				else if($cat === 'subcategory') echo "onchange=\"addSelect('$cat');\" required"; 
			?>>
		<option value=""></option>
	<?php if(isset($enums[$cat])) { foreach($enums[$cat] as $e) { ?>
		<option value="<?php echo $e; ?>" <?php if($e === $item[$cat]) { echo "selected"; } ?>><?php echo $e; ?></option>
	<?php } } ?>
	</select></td>
	<?php } ?></tr>

<!-- ===== Angebot und Online ===== -->
<?php
	$check = 'checked';
	$item_offer = "";
	$item_online = "";
	if(isset($item['offer'])) $item_offer = $item['offer'];
	if(isset($item['online'])) $item_online = $item['online'];
	$log->debug(__LINE__ . " $app Id=" . $item['id'] . ", Offer=" . $item_offer . ", Online=" . $item_online); ?>
	<td class="input"><label> Angebot/Online: </label></td><td>
		<input type="checkbox" id="offer" name="offer" onClick="add('offer');check('offer');"
		<?php if(isset($item['offer']) AND $item['offer'] === 1) { echo "value=\"1\" " . $check; } 
		else { echo "value=\"0\""; } ?>> /
		<input type="checkbox" id="online" name="online" onClick="add('online');check('online');"
		<?php if(isset($item['online']) AND $item['online'] === 1) { echo "value=\"1\" " . $check; } 
		else if(!isset($item['online'])) { echo "value=\"1\" " . $check; } 
		else { echo "value=\"0\""; } ?>
		></td></tr>

<!-- ===== Eingabefelder ===== -->
        <tr><td class="input"><label>Name * : </label></td><td>
			<input type="text" name="name" required placeholder="z.B. Jeanshose, blau" 
				value="<?php echo $item['name']; ?>" onChange="add('name')">
        </td>
        <td class="input"><label>Kurztext * : </label></td><td>
			<input type="text" name="short" placeholder="z.B. Größe M, guter Zustand" value="<?php echo $item['short']; ?>" class="short" onChange="add('short')" required>
        </td></tr>
        <tr><td class="input"><label>Beschreibung * (Html): </label></td><td colspan=3>
			<textarea type="text" name="description"
				value="" class="desc" cols="65" rows="7" onChange="add('description')" required><?php echo $item['description']; ?></textarea>
        </td></tr>
        <tr><td class="input"><label>Image * : </label></td><td colspan=3 style="text-align:left;">
			<input type="file" name="image" onchange="add('image')" <?php if(!isset($item['image'])) echo "required"; ?>>
			<span style="font-size:20px; color:darkgreen; margin-left:10px;">File: <?php echo $item['image']; ?></span>
        </td></tr>
        <tr><td class="input"><label>Preis * (€): </label></td><td>
			<input type="text" name="price" placeholder="z.B. 10,20" value="<?php echo $item['price']; ?>" onChange="add('price')" required>
        	</td>
        <td class="input"><label>Bestand * : </label></td><td>
			<input type="text" name="stock" placeholder="z.B. 25" value="<?php echo $item['stock']; ?>" onChange="add('stock')" required>
        </td></tr>
        <tr><td class="input"><label>Barcode: </label></td><td colspan=3 style="text-align:left;";>
			<input type="text" name="barcode" placeholder="Barcode" value="<?php echo $item['barcode']; ?>" disabled readonly>
			<span> (<?php echo $item['category'];?>-<?php echo $item['subcategory'];?>-<?php echo $item['id'];?>)</span>
        </td></tr>

<!-- ---------------------- Submit -------------------- -->
	<tr><td class="button" colspan=4>
		<button type="submit" name="submit_edit" value="<?php echo $button_value;?>"><?php echo $button_name;?></button>
	</td></tr>
</table>
</form>
(* = Pflichtfeld)

