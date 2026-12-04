<?php

/** Shared person cards. Inputs: cardPersons, optional cardRole callback and cardDates. */
if (empty($personCardsStylesLoaded)) {
    echo '<link rel="stylesheet" href="' . ROOTPATH . '/css/usertable.css?v=' . OSIRIS_BUILD . '">';
    $personCardsStylesLoaded = true;
}
$seenCards = [];
?>
<table class="table full-cards w-full">
    <tbody>
        <?php
        foreach ($cardPersons as $cardPerson):
            if (is_string($cardPerson)) $cardPerson = ['user' => $cardPerson];
            $cardPerson = DB::doc2Arr($cardPerson);
            if (!is_array($cardPerson)) continue;
            $username = (string) ($cardPerson['user'] ?? '');
            $name = trim($cardPerson['name'] ?? (($cardPerson['first'] ?? '') . ' ' . ($cardPerson['last'] ?? '')));
            if ($name === '' && $username !== '') $name = $DB->getNameFromId($username);
            if ($name === '') continue;
            $role = isset($cardRole) && is_callable($cardRole) ? $cardRole($cardPerson) : '';
            $start = $cardPerson['start'] ?? ($cardDates['start'] ?? null);
            $end = $cardPerson['end'] ?? ($cardDates['end'] ?? null);
            $endDate = valueFromDateArray($end);
            $past = is_string($endDate) && $endDate !== '' && $endDate < date('Y-m-d');
            $identity = json_encode([$username ?: $name, $role, $start, $end]);
            if (isset($seenCards[$identity])) continue;
            $seenCards[$identity] = true;
        ?>
            <tr>
                <td class="<?= $past ? 'inactive' : '' ?>">
                    <div class="d-flex align-items-center">
                        <?php if ($username !== ''): ?><?= $Settings->printProfilePicture($username, 'profile-img mr-20') ?><?php endif; ?>
                        <div class="w-full">
                            <h5 class="my-0"><?php if ($username !== ''): ?><a href="<?= ROOTPATH ?>/profile/<?= rawurlencode($username) ?>"><?= e($name) ?></a><?php else: ?><?= e($name) ?><?php endif; ?></h5>
                            <div class="d-flex align-items-center gap-10 flex-wrap">
                                <?php if ($role !== ''): ?><?= e($role) ?><?php endif; ?>
                                <?php if (!empty($cardPerson['reporter'])): ?><span class="badge" data-title="<?= t('infrastructures.reporter') ?>" data-toggle="tooltip"><i class="ph ph-clipboard-text m-0"></i></span><?php endif; ?>
                            </div>
                            <?php if ($start || $end): ?><div class="text-muted"><?= fromToYear($start, $end, true) ?></div><?php endif; ?>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>

    </tbody>
</table>