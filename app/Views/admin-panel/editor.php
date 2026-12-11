<?php $record=$data['record'];$id=$data['id'];$actionUrl=$base.'/'.($id?:'new');$languages=['en'=>'English','fr'=>'Français','de'=>'Deutsch','nl'=>'Nederlands (BE)']; ?>
<form method="post" action="<?= $e($actionUrl) ?>" class="panel-card"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="action" value="save">
<div class="row"><div class="col-md-8"><label class="form-label" for="record-key">Record key</label><input id="record-key" class="form-control mb-3" name="record_key" value="<?= $e($record['record_key']??'') ?>" <?= $id?'readonly':'required' ?>></div>
<?php if($section!=='pages'): ?><div class="col-md-4"><?php $field('sort_order',['Display order','number',0,100000],$record['sort_order']??0); ?></div><?php endif; ?></div>
<?php $field('enabled',['Published / enabled','bool'],$record['enabled']??0); ?>
<?php foreach($data['common'] as $name=>$def){$field('data['.$name.']',$def,$record['payload'][$name]??\Quint\Admin\Registry::defaultValue($def));} ?>
<div class="locale-nav" aria-label="Languages"><?php foreach($languages as $code=>$label): ?><a href="#locale-<?= $e($code) ?>"><?= $e($label) ?></a><?php endforeach; ?></div>
<?php foreach($languages as $code=>$label): ?><fieldset id="locale-<?= $e($code) ?>" class="locale-section"><legend><?= $e($label) ?></legend><?php foreach($data['localized'] as $name=>$def){$field('t['.$code.']['.$name.']',$def,$record['translations'][$code][$name]??'');} ?></fieldset><?php endforeach; ?>
<button class="btn btn-primary">Save changes</button></form>
<?php if($id&&($record['record_key']??'')!=='home'): ?><details class="panel-card mt-3"><summary>Delete record</summary><p>This removes the record and its translations.</p><form method="post" action="<?= $e($actionUrl) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn btn-outline-danger" name="action" value="delete">Confirm deletion</button></form></details><?php endif; ?>
