<?php

declare(strict_types=1);

function career_valid_date(string $value): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();

    if (
        $date === false
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $value
    ) {
        return null;
    }

    return $date;
}

function career_statuses(): array
{
    return [
        'saved' => 'Saved',
        'applied' => 'Applied',
        'interview' => 'Interview',
        'offer' => 'Offer',
        'rejected' => 'Rejected',
        'withdrawn' => 'Withdrawn',
    ];
}

function career_types(): array
{
    return [
        'internship' => 'Internship',
        'full_time' => 'Full-time',
        'part_time' => 'Part-time',
        'contract' => 'Contract',
        'freelance' => 'Freelance',
        'other' => 'Other',
    ];
}

function career_redirect(string $stage = 'active', ?int $editId = null): never
{
    $query = ['stage' => $stage];
    if ($editId !== null) {
        $query['edit'] = $editId;
    }

    redirect('/career?' . http_build_query($query));
}

function career_page_data(PDO $pdo, int $userId, string $stage, string $search): array
{
    $filterSql = match ($stage) {
        'active' => " AND status IN ('saved', 'applied', 'interview', 'offer')",
        'closed' => " AND status IN ('rejected', 'withdrawn')",
        'saved', 'applied', 'interview', 'offer', 'rejected', 'withdrawn' => ' AND status = :stage',
        default => '',
    };

    $opportunityQuery = $pdo->prepare(
        'SELECT id, company, role_title, opportunity_type, location, status,
                date_applied, follow_up_date, url, notes, created_at, updated_at
         FROM career_opportunities
         WHERE user_id = :user_id'
         . $filterSql
         . ' AND (
                :search_text = \'\'
                OR company LIKE :company_pattern
                OR role_title LIKE :role_pattern
                OR location LIKE :location_pattern
           )
         ORDER BY follow_up_date IS NULL, follow_up_date ASC, updated_at DESC
         LIMIT 100'
    );
    $searchPattern = '%' . $search . '%';
    $parameters = [
        'user_id' => $userId,
        'search_text' => $search,
        'company_pattern' => $searchPattern,
        'role_pattern' => $searchPattern,
        'location_pattern' => $searchPattern,
    ];
    if (in_array($stage, ['saved', 'applied', 'interview', 'offer', 'rejected', 'withdrawn'], true)) {
        $parameters['stage'] = $stage;
    }
    $opportunityQuery->execute($parameters);

    $countsQuery = $pdo->prepare(
        "SELECT COUNT(*) AS all_count,
                SUM(status IN ('saved', 'applied', 'interview', 'offer')) AS active_count,
                SUM(status = 'applied') AS applied_count,
                SUM(status = 'interview') AS interview_count,
                SUM(status = 'offer') AS offer_count,
                SUM(status IN ('rejected', 'withdrawn')) AS closed_count,
                SUM(status IN ('saved', 'applied', 'interview', 'offer')
                    AND follow_up_date IS NOT NULL AND follow_up_date <= :today) AS follow_up_count
         FROM career_opportunities
         WHERE user_id = :user_id"
    );
    $countsQuery->execute(['user_id' => $userId, 'today' => date('Y-m-d')]);

    return [
        'opportunities' => $opportunityQuery->fetchAll(),
        'counts' => $countsQuery->fetch(),
        'stage' => $stage,
        'search' => $search,
        'statuses' => career_statuses(),
        'types' => career_types(),
    ];
}

function handle_career(PDO $pdo, ?array $user, string $method): void
{
    if ($user === null) {
        redirect('/login');
    }

    $userId = (int) $user['id'];
    $validStages = ['all', 'active', 'saved', 'applied', 'interview', 'offer', 'closed', 'rejected', 'withdrawn'];
    $stage = post_string_from_query('stage');
    if (!in_array($stage, $validStages, true)) {
        $stage = 'active';
    }

    if ($method === 'GET') {
        $search = trim(post_string_from_query('q'));
        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }
        $data = career_page_data($pdo, $userId, $stage, $search);

        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $editingOpportunity = null;
        if ($editId !== false && $editId !== null) {
            $editQuery = $pdo->prepare(
                'SELECT id, company, role_title, opportunity_type, location, status,
                        date_applied, follow_up_date, url, notes
                 FROM career_opportunities
                 WHERE id = :id AND user_id = :user_id'
            );
            $editQuery->execute(['id' => $editId, 'user_id' => $userId]);
            $editingOpportunity = $editQuery->fetch();
            if ($editingOpportunity === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        render_view(
            'career.php',
            $data + ['editingOpportunity' => $editingOpportunity],
            $user,
            take_flash()
        );
        return;
    }

    if ($method !== 'POST') {
        http_response_code(405);
        header('Allow: GET, POST');
        return;
    }

    if (!verify_csrf_token()) {
        http_response_code(403);
        exit('This form expired. Reload the page and try again.');
    }

    $action = post_string('action');
    $stage = post_string('stage');
    if (!in_array($stage, $validStages, true)) {
        $stage = 'active';
    }

    if ($action === 'save_opportunity') {
        $idRaw = post_string('opportunity_id');
        $opportunityId = $idRaw === '' ? null : filter_var($idRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $company = trim(post_string('company'));
        $roleTitle = trim(post_string('role_title'));
        $type = post_string('opportunity_type');
        $location = trim(post_string('location'));
        $status = post_string('status');
        $dateApplied = trim(post_string('date_applied'));
        $followUpDate = trim(post_string('follow_up_date'));
        $url = trim(post_string('url'));
        $notes = trim(post_string('notes'));
        $errors = [];

        if ($company === '' || mb_strlen($company) > 120) {
            $errors[] = 'Enter a company or organisation name of 1 to 120 characters.';
        }
        if ($roleTitle === '' || mb_strlen($roleTitle) > 180) {
            $errors[] = 'Enter a role or opportunity name of 1 to 180 characters.';
        }
        if (!array_key_exists($type, career_types())) {
            $errors[] = 'Choose a valid opportunity type.';
        }
        if (mb_strlen($location) > 120) {
            $errors[] = 'Location must be 120 characters or fewer.';
        }
        if (!array_key_exists($status, career_statuses())) {
            $errors[] = 'Choose a valid application status.';
        }
        if ($dateApplied !== '' && career_valid_date($dateApplied) === null) {
            $errors[] = 'Choose a valid application date.';
        }
        if ($followUpDate !== '' && career_valid_date($followUpDate) === null) {
            $errors[] = 'Choose a valid follow-up date.';
        }
        if ($url !== '' && (
            mb_strlen($url) > 2048
            || filter_var($url, FILTER_VALIDATE_URL) === false
            || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
        )) {
            $errors[] = 'Enter a valid website address beginning with http:// or https://.';
        }
        if (mb_strlen($notes) > 5000) {
            $errors[] = 'Notes must be 5,000 characters or fewer.';
        }
        if ($opportunityId === false) {
            $errors[] = 'This opportunity could not be identified.';
        } elseif ($opportunityId !== null) {
            $ownerCheck = $pdo->prepare(
                'SELECT id FROM career_opportunities WHERE id = :id AND user_id = :user_id'
            );
            $ownerCheck->execute(['id' => $opportunityId, 'user_id' => $userId]);
            if ($ownerCheck->fetchColumn() === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        if ($errors !== []) {
            set_flash('error', implode(' ', $errors));
            career_redirect($stage, $opportunityId !== null && $opportunityId !== false ? $opportunityId : null);
        }

        $values = [
            'user_id' => $userId,
            'company' => $company,
            'role_title' => $roleTitle,
            'opportunity_type' => $type,
            'location' => $location,
            'status' => $status,
            'date_applied' => $dateApplied === '' ? null : $dateApplied,
            'follow_up_date' => $followUpDate === '' ? null : $followUpDate,
            'url' => $url === '' ? null : $url,
            'notes' => $notes,
        ];

        if ($opportunityId === null) {
            $save = $pdo->prepare(
                'INSERT INTO career_opportunities
                    (user_id, company, role_title, opportunity_type, location, status,
                     date_applied, follow_up_date, url, notes)
                 VALUES
                    (:user_id, :company, :role_title, :opportunity_type, :location, :status,
                     :date_applied, :follow_up_date, :url, :notes)'
            );
            $save->execute($values);
            set_flash('success', 'Work or internship opportunity added.');
        } else {
            $values['id'] = $opportunityId;
            $save = $pdo->prepare(
                'UPDATE career_opportunities
                 SET company = :company, role_title = :role_title,
                     opportunity_type = :opportunity_type, location = :location,
                     status = :status, date_applied = :date_applied,
                     follow_up_date = :follow_up_date, url = :url, notes = :notes
                 WHERE id = :id AND user_id = :user_id'
            );
            $save->execute($values);
            set_flash('success', 'Opportunity updated.');
        }

        career_redirect($stage);
    }

    if ($action === 'update_status') {
        $opportunityId = filter_var(post_string('opportunity_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $status = post_string('status');
        if ($opportunityId === false || !array_key_exists($status, career_statuses())) {
            http_response_code(422);
            exit('A valid opportunity and application status are required.');
        }

        $updateStatus = $pdo->prepare(
            'UPDATE career_opportunities SET status = :status
             WHERE id = :id AND user_id = :user_id'
        );
        $updateStatus->execute([
            'status' => $status,
            'id' => $opportunityId,
            'user_id' => $userId,
        ]);
        if ($updateStatus->rowCount() === 0) {
            $exists = $pdo->prepare(
                'SELECT id FROM career_opportunities WHERE id = :id AND user_id = :user_id'
            );
            $exists->execute(['id' => $opportunityId, 'user_id' => $userId]);
            if ($exists->fetchColumn() === false) {
                http_response_code(404);
                render_view('not-found.php', [], $user);
                return;
            }
        }

        set_flash('success', 'Application status updated.');
        career_redirect($stage);
    }

    if ($action === 'delete_opportunity') {
        $opportunityId = filter_var(post_string('opportunity_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($opportunityId === false) {
            http_response_code(422);
            exit('A valid opportunity is required.');
        }

        $delete = $pdo->prepare(
            'DELETE FROM career_opportunities WHERE id = :id AND user_id = :user_id'
        );
        $delete->execute(['id' => $opportunityId, 'user_id' => $userId]);
        if ($delete->rowCount() === 0) {
            http_response_code(404);
            render_view('not-found.php', [], $user);
            return;
        }

        set_flash('success', 'Opportunity deleted.');
        career_redirect($stage);
    }

    http_response_code(400);
    exit('The requested career action is not supported.');
}
