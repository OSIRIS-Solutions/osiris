<?php global $osiris; ?>
<div class="data-module col-sm-<?= $width ?>" data-module="infrastructure-collaborative">
        <h5>
            <?= e($label) ?>
        </h5>

        <?php
        $collaborative = $this->form['collaborative'] ?? false;
        ?>
        <div class="form-group">
            <label for="collaborative">
                <?= t('infrastructures.is_this_a_collaborative_research_infrastructure') ?>

            </label>
            <div>
                <input type="radio" name="values[collaborative]" id="collaborative-yes" value="yes" <?= ($collaborative) ? 'checked' : '' ?>>
                <label for="collaborative-yes">Yes</label>
                <input type="radio" name="values[collaborative]" id="collaborative-no" value="no" <?= (!$collaborative) ? 'checked' : '' ?>>
                <label for="collaborative-no">No</label>
            </div>

            <div id="form-collaborative" style="display: <?= ($collaborative) ? 'block' : 'none' ?>;" class="box padded">

                <?php
                $collab = $this->form['collaborators'] ?? [];
                $institute = $Settings->get('affiliation_details');
                $institute_name = $institute['name'] ?? $institute['id'] ?? 'Your Institute';
                $coordinator_institute = $this->form['coordinator_institute'] ?? empty($this->form['coordinator_organization']);
                $coordinator_organization = $this->form['coordinator_organization'] ?? null;
                ?>
                <div class="form-group my-10">
                    <label for="collaborators">
                        <?= t('infrastructures.cooperation_partners') ?>

                    </label>
                    <table class="table simple">
                        <thead>
                            <tr>
                                <th><?= t('common.name') ?></th>
                                <th><?= t('common.coordinator') ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="collaborators">
                            <tr>
                                <td>
                                    <b><?= $institute_name ?></b><br>
                                    <small class="text-muted"><?= t('infrastructures.this_is_your_institute') ?></small>
                                </td>
                                <td>
                                    <div class="custom-radio">
                                        <input type="radio" name="values[coordinator]" id="coordinator" value="0" <?= ($coordinator_institute) ? 'checked' : '' ?>>
                                        <label for="coordinator" class="empty"></label>
                                    </div>
                                </td>
                                <td></td>
                            </tr>
                            <?php
                            $collaborators = $this->form['collaborators'] ?? [];
                            foreach ($collaborators as $org_id) {
                                $collab = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($org_id)]);
                                if (empty($collab)) continue;
                                $is_coord = ((string) $coordinator_organization === (string) $collab['_id']);
                            ?>
                                <tr data-row="<?= $org_id ?>">
                                    <td>
                                        <?= $collab['name'] ?>
                                        <br>
                                        <small class="text-muted">
                                            <?= $collab['location'] ?? null ?>
                                        </small>
                                        <input type="hidden" name="values[collaborators][]" value="<?= $org_id ?>" class="form-control">
                                    </td>
                                    <td>
                                        <div class="custom-radio">
                                            <input type="radio" name="values[coordinator]" id="coordinator-<?= $org_id ?>" value="<?= $org_id ?>" <?= ($is_coord) ? 'checked' : '' ?> required>
                                            <label for="coordinator-<?= $org_id ?>" class="empty"></label>
                                        </div>
                                    </td>
                                    <td><button type="button" class="btn danger remove-collab" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>

                    <div class="form-group mt-20 box padded bg-light">
                        <?php
                        $orgSearch = [
                            'label' => t('infrastructures.add_cooperation_partner'),
                            'table' => '#collaborators', 'mode' => 'coordinator',
                        ];
                        include BASEPATH . '/components/organization-search.php';
                        ?>
                    </div>

                </div>
            </div>

        </div>
        <script>
            document.getElementById('collaborative-yes').addEventListener('change', function() {
                document.getElementById('form-collaborative').style.display = 'block';
                // enable required for all collaborators
                const inputs = document.querySelectorAll('#collaborators input[type="radio"]');
                inputs.forEach(input => {
                    input.required = true;
                });
            });
            document.getElementById('collaborative-no').addEventListener('change', function() {
                document.getElementById('form-collaborative').style.display = 'none';
                // disable required for all collaborators
                const inputs = document.querySelectorAll('#collaborators input[type="radio"]');
                inputs.forEach(input => {
                    input.required = false;
                });
            });
        </script>

</div>
