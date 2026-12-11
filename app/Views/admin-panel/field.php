<?php $type=$def[1];$id='field-'.preg_replace('/[^a-zA-Z0-9_-]/','-',$name); ?>
<div class="mb-3">
<?php if($type==='bool'): ?>
<input type="hidden" name="<?= $e($name) ?>" value="0"><div class="form-check"><input class="form-check-input" id="<?= $e($id) ?>" type="checkbox" name="<?= $e($name) ?>" value="1" <?= (int)$value?'checked':'' ?>><label class="form-check-label" for="<?= $e($id) ?>"><?= $e($def[0]) ?></label></div>
<?php else: ?>
<label class="form-label" for="<?= $e($id) ?>"><?= $e($def[0]) ?></label>
<?php if($type==='textarea'): ?><textarea class="form-control" id="<?= $e($id) ?>" name="<?= $e($name) ?>" rows="5"><?= $e((string)$value) ?></textarea>
<?php elseif($type==='select'): ?><select class="form-select" id="<?= $e($id) ?>" name="<?= $e($name) ?>"><?php foreach($def[2] as $key=>$label): ?><option value="<?= $e((string)$key) ?>" <?= (string)$key===(string)$value?'selected':'' ?>><?= $e($label) ?></option><?php endforeach; ?></select>
<?php elseif($type==='secret'): ?><input class="form-control" id="<?= $e($id) ?>" type="password" name="<?= $e($name) ?>" autocomplete="new-password" placeholder="<?= $value==='configured'?'Configured — leave blank to retain':'Not configured' ?>"><label class="form-check-label mt-2"><input type="checkbox" name="clear[<?= $e(substr($name,5,-1)) ?>]" value="1"> Clear saved secret</label>
<?php else: ?><input class="form-control" id="<?= $e($id) ?>" name="<?= $e($name) ?>" type="<?= $e(in_array($type,['color','number','email'],true)?$type:'text') ?>" value="<?= $e((string)$value) ?>" <?= $type==='number'?'min="'.(int)$def[2].'" max="'.(int)$def[3].'"':'' ?>>
<?php endif; endif; ?></div>
