<?php

namespace App\Controllers;

use App\Models\DashboardModel;
use App\Models\ViewHistoryModel;
use App\Models\OfficeModel;
use App\Models\ActionModel;
use App\Models\SourceModel;
use App\Models\StatusModel;
use App\Models\TypeModel;
use App\Models\UserModel;
use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index()
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');

        $userModel = new UserModel();
        $currentUser = $userModel->find($userId);

        $officeModel = new OfficeModel();
        $activeOfficeId = session()->get('activeOfficeId') ?? ($currentUser['office_id'] ?? null);
        $activeOfficeName = session()->get('activeOfficeName');

        if (empty($activeOfficeName) && $activeOfficeId) {
            $officeRow = $officeModel->find($activeOfficeId);
            $activeOfficeName = $officeRow['office'] ?? '';
            session()->set('activeOfficeId', $activeOfficeId);
            session()->set('activeOfficeName', $activeOfficeName);
        }

        $request  = service('request');
        $status   = $request->getGet('status');
        $action   = $request->getGet('action');
        $voided   = $request->getGet('voided');
        $query    = $request->getGet('query');
        $fromDate = $request->getGet('fromDate');
        $toDate   = $request->getGet('toDate');

        if (empty($fromDate)) $fromDate = date('Y-m-d');
        if (empty($toDate)) $toDate = date('Y-m-d');

        $isBoss = ($currentUser['id'] == 26);

        $latestOnly = 'history_id IN (SELECT MAX(history_id) FROM view_list_docu_history GROUP BY document_id)';

        $getBaseQuery = function () use ($latestOnly, $query, $fromDate, $toDate, $isBoss, $activeOfficeId) {
            $model = new ViewHistoryModel();
            $model->where($latestOnly, null, false);

            if (!$isBoss && $activeOfficeId) {
                $model->groupStart()
                    ->where('current_office', $activeOfficeId)
                    ->orWhere('office_id', $activeOfficeId)
                    ->groupEnd();
            }

            if (!empty($query)) {
                $model->groupStart()
                    ->like('subject', $query)
                    ->orLike('qril_no', $query)
                    ->orLike('reference_no', $query)
                    ->orLike('concerned_staff', $query)
                    ->orLike('office', $query)
                    ->orLike('external_office', $query)
                    ->groupEnd();
            }

            if ($fromDate && $toDate) {
                $start = $fromDate . ' 00:00:00';
                $end   = $toDate . ' 23:59:59';

                $model->groupStart()
                    ->groupStart()
                    ->where('received_at >=', $start)
                    ->where('received_at <=', $end)
                    ->groupEnd()
                    ->orGroupStart()
                    ->where('outgoing_dt >=', $start)
                    ->where('outgoing_dt <=', $end)
                    ->groupEnd()
                    ->groupEnd();
            }
            return $model;
        };

        $excludeVoided = function ($qb) {
            return $qb->groupStart()->where('if_voided', 0)->orWhere('if_voided IS NULL')->groupEnd();
        };

        $voidedDocuments      = $getBaseQuery()->where('if_voided', 1)->countAllResults();
        $totalDocuments       = $excludeVoided($getBaseQuery())->countAllResults();
        $notDeployedDocuments = $excludeVoided($getBaseQuery()->where('status_id', 1))->countAllResults();
        $deployedDocuments    = $excludeVoided($getBaseQuery()->where('status_id', 2))->countAllResults();
        $resolvedDocuments    = $excludeVoided($getBaseQuery()->where('action_id', 2))->countAllResults();
        $unresolvedDocuments  = $excludeVoided($getBaseQuery()->where('action_id', 1))->countAllResults();

        $tableModel = $getBaseQuery();

        if ($voided == 'true') {
            $tableModel->where('if_voided', 1);
        } else {
            $excludeVoided($tableModel);

            if ($status) {
                $tableModel->where('status_id', $status);
            }
            if ($action) {
                $tableModel->where('action_id', $action);
            }
        }

        $perPage   = 10;
        $documents = $tableModel->orderBy('history_id', 'DESC')->paginate($perPage);
        $pager     = $tableModel->pager;

        if (!empty($documents)) {
            $docIds = array_column($documents, 'document_id');
            $dashboardModel = new DashboardModel();
            $pk = $dashboardModel->primaryKey ?? 'id';

            $masterDocs = $dashboardModel->whereIn($pk, $docIds)->findAll();
            $masterMap  = [];
            foreach ($masterDocs as $m) {
                $masterMap[$m[$pk]] = $m;
            }

            foreach ($documents as &$docRow) {
                $m = $masterMap[$docRow['document_id']] ?? null;
                if ($m) {
                    if (empty($docRow['processing_days']) && !empty($m['processing_days'])) {
                        $docRow['processing_days'] = $m['processing_days'];
                    }
                    if (empty($docRow['due_date']) && !empty($m['due_date'])) {
                        $docRow['due_date'] = $m['due_date'];
                    }
                    if (empty($docRow['qr_code_path'])) {
                        $docRow['qr_code_path'] = $m['qr_code_path'] ?? $m['qrcode_path'] ?? '';
                    }
                }
            }
            unset($docRow);
        }

        $tableTitle = "All Documents";
        if ($voided == 'true') {
            $tableTitle = "Voided Documents";
        } elseif ($status) {
            if ($status == 1) $tableTitle = "Incoming Documents";
            elseif ($status == 2) $tableTitle = "Outgoing Documents";
            elseif ($status == 3) $tableTitle = "Final - Closed Documents";
        } elseif ($action) {
            if ($action == 1) $tableTitle = "Pending Documents";
            elseif ($action == 2) $tableTitle = "Processed Documents";
        }

        if ($isBoss && $tableTitle === "All Documents") {
            $tableTitle = "Organization Global View";
        }

        if (!empty($query)) {
            $tableTitle = "Search: " . $query;
        }

        // 🟢 FIX 1: Calculate currentMaxId so the JS poller doesn't start at 0
        $db = \Config\Database::connect();
        $maxIdBuilder = $db->table('view_list_docu_history')->selectMax('history_id');
        if (!$isBoss && $activeOfficeId) {
            $maxIdBuilder->where('current_office', $activeOfficeId);
        }
        $maxIdRow = $maxIdBuilder->get()->getRowArray();
        $currentMaxId = (int) ($maxIdRow['history_id'] ?? 0);

        // Calculate ARTA counts for the dashboard alert banner
        $artaBuilder = $db->table('view_list_docu_history')
            ->where($latestOnly, null, false);
        if (!$isBoss && $activeOfficeId) {
            $artaBuilder->groupStart()
                ->where('current_office', $activeOfficeId)
                ->orWhere('office_id', $activeOfficeId)
                ->groupEnd();
        }
        $allLatest = $artaBuilder->get()->getResultArray();
        $today = date('Y-m-d');
        $dueTodayCount = 0;
        $overdueCount = 0;

        foreach ($allLatest as $h) {
            if (empty($h['due_date']) || !empty($h['if_voided']) || ($h['status_id'] ?? 0) == 3 || ($h['action_id'] ?? 0) == 2) {
                continue;
            }
            $dueDate = date('Y-m-d', strtotime($h['due_date']));
            if ($dueDate === $today) {
                $dueTodayCount++;
            } elseif ($dueDate < $today) {
                $overdueCount++;
            }
        }

        $actionModel = new ActionModel();
        $sourceModel = new SourceModel();
        $statusModel = new StatusModel();
        $typeModel   = new TypeModel();

        $data = [
            'currentUser'          => $currentUser,
            'activeOfficeId'       => $activeOfficeId,
            'activeOfficeName'     => $activeOfficeName,
            'currentMaxId'         => $currentMaxId,
            'dueTodayCount'        => $dueTodayCount,
            'overdueCount'         => $overdueCount,
            'documents'            => $documents,
            'pager'                => $pager,
            'totalDocuments'       => $totalDocuments,
            'notDeployedDocuments' => $notDeployedDocuments,
            'deployedDocuments'    => $deployedDocuments,
            'resolvedDocuments'    => $resolvedDocuments,
            'unresolvedDocuments'  => $unresolvedDocuments,
            'voidedDocuments'      => $voidedDocuments,
            'query'                => $query,
            'fromDate'             => $fromDate,
            'toDate'               => $toDate,
            'tableTitle'           => $tableTitle,
            'offices'              => $officeModel->findAll(),
            'actions'              => $actionModel->findAll(),
            'sources'              => $sourceModel->findAll(),
            'statuses'             => $statusModel->findAll(),
            'types'                => $typeModel->findAll(),
        ];

        return view('dashboard_view', $data);
    }

    public function latestDocumentId()
    {
        $userId = session()->get('user_id');
        if (!$userId) return $this->response->setJSON(['latestId' => 0]);

        $isBoss = ($userId == 26);
        $activeOfficeId = session()->get('activeOfficeId') ?? session()->get('office_id');

        $db = \Config\Database::connect();
        $builder = $db->table('view_list_docu_history')->selectMax('history_id');

        if (!$isBoss && $activeOfficeId) {
            $builder->where('current_office', $activeOfficeId);
        }

        $result = $builder->get()->getRowArray();
        return $this->response->setJSON(['latestId' => (int) ($result['history_id'] ?? 0)]);
    }

    public function sessionCheck()
    {
        if (!session()->get('user_id')) {
            return $this->response->setStatusCode(401, 'Unauthorized');
        }
        return $this->response->setStatusCode(200, 'OK');
    }

    public function track($docId)
    {
        try {
            $viewHistoryModel = new ViewHistoryModel();

            $historyList = $viewHistoryModel->asArray()->where('document_id', $docId)->findAll();

            usort($historyList, function ($a, $b) {
                $dateA = $a['received_at'] ?? $a['outgoing_dt'] ?? $a['created_at'] ?? '1970-01-01';
                $dateB = $b['received_at'] ?? $b['outgoing_dt'] ?? $b['created_at'] ?? '1970-01-01';
                return strtotime($dateB) <=> strtotime($dateA);
            });

            $response = [];
            $now = new \DateTime();

            for ($i = 0; $i < count($historyList); $i++) {
                $h = $historyList[$i];
                $map = [];

                $startTimeStr = $h['received_at'] ?? $h['outgoing_dt'] ?? $h['created_at'] ?? null;
                $startTime = ($startTimeStr && $startTimeStr !== '0000-00-00 00:00:00') ? new \DateTime($startTimeStr) : new \DateTime();

                if (!empty($h['received_at']) && $h['received_at'] !== '0000-00-00 00:00:00') {
                    $map['receivedDate'] = $startTime->format('M d, Y h:i A');
                } elseif (!empty($h['outgoing_dt']) && $h['outgoing_dt'] !== '0000-00-00 00:00:00') {
                    $map['outgoingDate'] = $startTime->format('M d, Y h:i A');
                } else {
                    $map['createdDate'] = $startTime->format('M d, Y h:i A');
                }

                if ($i === 0) {
                    $endTime = $now;
                } else {
                    $newerUpdate = $historyList[$i - 1];
                    $endTimeStr = $newerUpdate['received_at'] ?? $newerUpdate['outgoing_dt'] ?? $newerUpdate['created_at'] ?? null;
                    $endTime = ($endTimeStr && $endTimeStr !== '0000-00-00 00:00:00') ? new \DateTime($endTimeStr) : clone $startTime;
                }

                $interval = $startTime->diff($endTime);
                $days = $interval->days;
                $map['duration'] = $days > 0 ? $days . ' Day' . ($days > 1 ? 's' : '') : '0 Days';

                $location = !empty($h['current_office_name']) ? $h['current_office_name'] : ($h['office'] ?? 'External');
                $map['office'] = $location;

                $map['status']       = $h['status'] ?? 'No Status';
                $map['action']       = $h['action'] ?? 'No Action';
                $map['staff']        = $h['concerned_staff'] ?? '';
                $map['actionsTaken'] = $h['actions_taken'] ?? '';
                $map['remarks']      = $h['remarks'] ?? '';
                $map['voided']       = (!empty($h['if_voided']) && $h['if_voided'] == 1);

                $response[] = $map;
            }

            return $this->response->setJSON($response);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'error' => $e->getMessage()
            ]);
        }
    }

    public function addDocument()
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');

        $dashboardModel = new \App\Models\DashboardModel();
        $historyModel = new \App\Models\HistoryModel();
        $userModel = new \App\Models\UserModel();

        $currentUser = $userModel->find($userId);
        $activeOfficeId = session()->get('activeOfficeId') ?? ($currentUser['office_id'] ?? null);

        $inputQril = $this->request->getPost('doc_id') ?? $this->request->getPost('qril_no');
        $sourceId = $this->request->getPost('source_id');
        $typeId = $this->request->getPost('type_id');
        $subject = $this->request->getPost('docu_name') ?? $this->request->getPost('subject');
        $externalOffice = $this->request->getPost('external_office');
        $officeId = $this->request->getPost('office_id');

        $concernedStaff = $this->request->getPost('concernedStaff');
        $receivedAtInput = $this->request->getPost('receivedAt');
        $outgoingInput = $this->request->getPost('dateInput');
        $forwardToOfficeId = $this->request->getPost('forwardToOfficeId');
        $statusRemarks = $this->request->getPost('statusRemarks');
        $processingDays = $this->request->getPost('processingDays');
        $oneDriveUrl = $this->request->getPost('oneDriveUrl');
        $file = $this->request->getFile('attachmentInput');

        $formDate = !empty($outgoingInput) ? $outgoingInput : (!empty($receivedAtInput) ? $receivedAtInput : null);
        $finalDate = $formDate ? date('Y-m-d H:i:s', strtotime($formDate)) : date('Y-m-d H:i:s');

        try {
            $qrilCol = $this->getColumnName($dashboardModel, 'doc_id', 'qril_no');
            $sourceCol = $this->getColumnName($dashboardModel, 'source_id', 'docu_source_id');
            $typeCol   = $this->getColumnName($dashboardModel, 'type_id', 'docu_type_id');
            $officeCol = $this->getColumnName($dashboardModel, 'office_id', 'origin_office_id');
            $docuIdCol = $this->getColumnName($historyModel, 'docu_id', 'document_id');

            $savedDoc = null;
            $isExternal = ($sourceId == 2);

            if (!$isExternal && !empty(trim($inputQril))) {
                $savedDoc = $dashboardModel->where($qrilCol, trim($inputQril))->first();
            }

            if (!$savedDoc) {
                $docData = [
                    'created_by_id' => $userId,
                    'created_at'    => $finalDate,
                    'reference_no'  => $this->generateReferenceNo(),
                    'subject'       => $subject,
                    $sourceCol      => $sourceId,
                    $typeCol        => $typeId,
                ];

                if ($isExternal) {
                    $docData[$officeCol] = null;
                    $docData['external_office'] = $externalOffice;
                    $docData[$qrilCol] = empty(trim($inputQril)) ? null : $inputQril;
                } else {
                    $docData[$officeCol] = $officeId;
                    $docData['external_office'] = null;
                    $docData[$qrilCol] = $inputQril;
                }

                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $allowedExtensions = ['pdf', 'jpeg', 'jpg', 'png', 'docx', 'xlsx'];
                    $extension = strtolower($file->getClientExtension());

                    if (!in_array($extension, $allowedExtensions)) {
                        return redirect()->to('/dashboard')->with('error', 'Invalid file type.');
                    }

                    if ($file->getSize() > 5242880) {
                        return redirect()->to('/dashboard')->with('error', 'File is too large. Maximum size is 5MB.');
                    }

                    $newName = time() . '_' . $file->getClientName();
                    $file->move(FCPATH . 'uploads', $newName);

                    $docData['attachment'] = $newName;
                    $docData['attachment_path'] = FCPATH . 'uploads/' . $newName;
                } elseif (!empty(trim($oneDriveUrl))) {
                    $docData['attachment'] = trim($oneDriveUrl);
                    $docData['attachment_path'] = null;
                }

                if (!empty($processingDays) && is_numeric($processingDays)) {
                    $docData['processing_days'] = (int) $processingDays;
                    $docData['due_date']        = $this->calculateArtaDueDate($finalDate, (int) $processingDays);
                }

                $dashboardModel->builder()->insert($docData);
                $newDocId = $dashboardModel->db->insertID();
                $savedDoc = $dashboardModel->find($newDocId);

                $originOfficeId = $savedDoc[$officeCol] ?? -1;
                $isOrigin = ($originOfficeId == $activeOfficeId);

                if ($isOrigin && !empty($savedDoc[$qrilCol])) {
                    $qrService = new \App\Libraries\QrCodeService();
                    $qrPath    = $qrService->generateQrForDocument($savedDoc);

                    if ($qrPath) {
                        $primaryKey = $dashboardModel->primaryKey ?? 'id';
                        $qrCol      = $this->getColumnName($dashboardModel, 'qr_code_path', 'qrcode_path');
                        $dashboardModel->builder()
                            ->where($primaryKey, $savedDoc[$primaryKey])
                            ->update([$qrCol => $qrPath]);

                        session()->setFlashdata('qrCodePath', base_url('uploads/' . $qrPath));
                    }
                } else {
                    session()->setFlashdata('qrCodePath', null);
                }
            }

            $originOfficeId = $savedDoc[$officeCol] ?? -1;
            $isOrigin = ($originOfficeId == $activeOfficeId);
            $primaryKey = $dashboardModel->primaryKey ?? 'id';

            $statusCol = $this->getColumnName($historyModel, 'status_id', 'history_status_id');
            $actionCol = $this->getColumnName($historyModel, 'action_id', 'history_action_id');
            $createdByCol = $this->getColumnName($historyModel, 'created_by_id', 'history_created_by_id');
            $createdAtCol = $this->getColumnName($historyModel, 'created_at', 'history_created_at');

            $historyData = [
                $docuIdCol        => $savedDoc[$primaryKey],
                $createdByCol     => $userId,
                $createdAtCol     => date('Y-m-d H:i:s'),
                'concerned_staff' => $concernedStaff,
                'current_office'  => $activeOfficeId,
                'remarks'         => $statusRemarks,
            ];

            if ($isOrigin) {
                $historyData[$statusCol]   = 2;
                $historyData[$actionCol]   = 2;
                $historyData['outgoing_dt'] = $finalDate;
                $historyData['received_at'] = null;
                $historyData['from_office'] = $activeOfficeId;
                $historyData['to_office']   = !empty($forwardToOfficeId) ? $forwardToOfficeId : null;
            } else {
                $historyData[$statusCol]   = 1;
                $historyData[$actionCol]   = 1;
                $historyData['received_at'] = $finalDate;
                $historyData['outgoing_dt'] = null;
                $historyData['from_office'] = $savedDoc[$officeCol] ?? null;
                $historyData['to_office']   = $activeOfficeId;
            }

            $db = \Config\Database::connect();
            if (!empty($processingDays) && is_numeric($processingDays)) {
                $computedDueDate = $this->calculateArtaDueDate($finalDate, (int) $processingDays);
                if ($db->fieldExists('processing_days', $historyModel->table)) {
                    $historyData['processing_days'] = (int) $processingDays;
                }
                if ($db->fieldExists('due_date', $historyModel->table)) {
                    $historyData['due_date'] = $computedDueDate;
                }
            }

            $historyModel->builder()->insert($historyData);

            return redirect()->to('/dashboard')->with('addSuccess', 'true');
        } catch (\Exception $e) {
            log_message('error', $e->getMessage());
            return redirect()->to('/dashboard')->with('error', 'Database Error: ' . $e->getMessage());
        }
    }

    public function updateDocument()
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');

        $id = $this->request->getPost('id') ?? $this->request->getPost('update_id');
        if (!$id) return redirect()->to('/dashboard')->with('updateError', 'Document ID is missing.');

        $receivedAtInput = $this->request->getPost('receivedAt') ?? $this->request->getPost('received_at');
        $dateInput = $this->request->getPost('dateInput') ?? $this->request->getPost('outgoing_dt');
        $concernedStaff = $this->request->getPost('concernedStaff') ?? $this->request->getPost('concerned_staff');
        $actionId = $this->request->getPost('action') ?? $this->request->getPost('action_id');
        $statusId = $this->request->getPost('status') ?? $this->request->getPost('status_id');
        $forwardToOfficeId = $this->request->getPost('forwardToOfficeId') ?? $this->request->getPost('to_office');
        $file = $this->request->getFile('attachmentInput') ?? $this->request->getFile('attachment');
        $oneDriveUrl = $this->request->getPost('oneDriveUrl');
        $removeAttachment = $this->request->getPost('removeAttachment');
        $statusRemarks = $this->request->getPost('statusRemarks') ?? $this->request->getPost('remarks');
        $actionsTaken = $this->request->getPost('actionsTaken') ?? $this->request->getPost('actions_taken');
        $processingDays = $this->request->getPost('processingDays') ?? $this->request->getPost('processing_days');

        $dashboardModel = new \App\Models\DashboardModel();
        $historyModel = new \App\Models\HistoryModel();
        $userModel = new \App\Models\UserModel();
        $currentUser = $userModel->find($userId);

        $activeOfficeId = session()->get('activeOfficeId') ?? ($currentUser['office_id'] ?? null);

        try {
            $masterDoc = $dashboardModel->find($id);
            if (!$masterDoc) return redirect()->to('/dashboard')->with('error', 'Document Not Found');

            $dashBuilder = $dashboardModel->builder();
            $primaryKey = $dashboardModel->primaryKey;

            if (!empty($processingDays) && is_numeric($processingDays)) {
                $baseDate = $dateInput ?: ($receivedAtInput ?: ($masterDoc['created_at'] ?? date('Y-m-d H:i:s')));
                $dashBuilder->where($primaryKey, $id)->update([
                    'processing_days' => (int) $processingDays,
                    'due_date'        => $this->calculateArtaDueDate($baseDate, (int) $processingDays),
                ]);
            }

            if ($removeAttachment === 'true') {
                if (!empty($masterDoc['attachment']) && strpos($masterDoc['attachment'], 'http') === false) {
                    $this->deleteFile($masterDoc['attachment']);
                }
                $dashBuilder->where($primaryKey, $id)->update(['attachment' => null, 'attachment_path' => null]);
            }

            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = time() . '_' . $file->getClientName();
                $file->move(FCPATH . 'uploads', $newName);
                $dashBuilder->where($primaryKey, $id)->update(['attachment' => $newName, 'attachment_path' => FCPATH . 'uploads/' . $newName]);
            } elseif (!empty(trim($oneDriveUrl))) {
                $dashBuilder->where($primaryKey, $id)->update(['attachment' => trim($oneDriveUrl), 'attachment_path' => null]);
            }

            $finalDate = $dateInput ?: ($receivedAtInput ?: date('Y-m-d H:i:s'));

            $docuIdCol = $this->getColumnName($historyModel, 'docu_id', 'document_id');
            $statusCol = $this->getColumnName($historyModel, 'status_id', 'history_status_id');
            $actionCol = $this->getColumnName($historyModel, 'action_id', 'history_action_id');
            $createdByCol = $this->getColumnName($historyModel, 'created_by_id', 'history_created_by_id');
            $createdAtCol = $this->getColumnName($historyModel, 'created_at', 'history_created_at');

            $historyData = [
                $docuIdCol        => $id,
                $createdByCol     => $userId,
                $createdAtCol     => date('Y-m-d H:i:s'),
                'concerned_staff' => $concernedStaff,
                'remarks'         => $statusRemarks,
                'actions_taken'   => $actionsTaken,
                'current_office'  => $activeOfficeId,
            ];

            if ($statusId == 3) {
                $historyData[$statusCol]    = 3;
                $historyData[$actionCol]    = 2;
                $historyData['received_at'] = $finalDate;
                $historyData['outgoing_dt'] = null;
                $historyData['from_office'] = $activeOfficeId;
                $historyData['to_office']   = null;
            } elseif ($statusId == 2) {
                $historyData[$statusCol]    = 2;
                $historyData[$actionCol]    = $actionId;
                $historyData['outgoing_dt'] = $finalDate;
                $historyData['received_at'] = null;
                $historyData['from_office'] = $activeOfficeId;
                $historyData['to_office']   = !empty($forwardToOfficeId) ? $forwardToOfficeId : null;
            } else {
                $officeCol = $this->getColumnName($dashboardModel, 'office_id', 'origin_office_id');

                $historyData[$statusCol]    = 1;
                $historyData[$actionCol]    = $actionId;
                $historyData['received_at'] = $finalDate;
                $historyData['outgoing_dt'] = null;
                $historyData['from_office'] = $masterDoc[$officeCol] ?? null;
                $historyData['to_office']   = $activeOfficeId;
            }

            $db = \Config\Database::connect();
            if (!empty($processingDays) && is_numeric($processingDays)) {
                $computedDueDate = $this->calculateArtaDueDate($finalDate, (int) $processingDays);
                if ($db->fieldExists('processing_days', $historyModel->table)) {
                    $historyData['processing_days'] = (int) $processingDays;
                }
                if ($db->fieldExists('due_date', $historyModel->table)) {
                    $historyData['due_date'] = $computedDueDate;
                }
            }

            $historyModel->builder()->insert($historyData);

            return redirect()->to('/dashboard')->with('updateSuccess', true);
        } catch (\Exception $e) {
            log_message('error', $e->getMessage());
            return redirect()->to('/dashboard')->with('updateError', 'Database Error: ' . $e->getMessage());
        }
    }

    public function voidDocument()
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');

        $id = $this->request->getPost('id');
        $remarks = $this->request->getPost('remarks');

        $dashboardModel = new DashboardModel();
        $historyModel = new \App\Models\HistoryModel();
        $userModel = new UserModel();

        $currentUser    = $userModel->find($userId);
        $activeOfficeId = session()->get('activeOfficeId') ?? ($currentUser['office_id'] ?? null);
        $doc            = $dashboardModel->find($id);

        if ($doc) {
            $docuIdCol    = $this->getColumnName($historyModel, 'docu_id', 'document_id');
            $statusCol    = $this->getColumnName($historyModel, 'status_id', 'history_status_id');
            $actionCol    = $this->getColumnName($historyModel, 'action_id', 'history_action_id');
            $createdByCol = $this->getColumnName($historyModel, 'created_by_id', 'history_created_by_id');
            $createdAtCol = $this->getColumnName($historyModel, 'created_at', 'history_created_at');

            $prevHistory = $historyModel->where($docuIdCol, $id)
                ->orderBy('id', 'DESC')
                ->first();

            if ($prevHistory && isset($prevHistory['if_voided']) && $prevHistory['if_voided'] == 1) {
                return redirect()->to('/dashboard')->with('error', 'This document is already voided.');
            }

            $originalStaff = !empty($prevHistory['concerned_staff']) ? $prevHistory['concerned_staff'] : 'Unassigned';

            $voidData = [
                $docuIdCol        => $id,
                $createdByCol     => $userId,
                $createdAtCol     => date('Y-m-d H:i:s'),
                'received_at'     => date('Y-m-d H:i:s'),
                'current_office'  => $activeOfficeId,
                'if_voided'       => 1,
                $statusCol        => $prevHistory[$statusCol] ?? null,
                $actionCol        => $prevHistory[$actionCol] ?? null,
                'from_office'     => $prevHistory['from_office'] ?? null,
                'to_office'       => $prevHistory['to_office'] ?? null,
                'outgoing_dt'     => $prevHistory['outgoing_dt'] ?? null,
                'concerned_staff' => $originalStaff . " [VOIDED: " . $remarks . "]"
            ];

            $historyModel->builder()->insert($voidData);

            return redirect()->to('/dashboard')->with('voidSuccess', true);
        }

        return redirect()->to('/dashboard')->with('error', 'Document Not Found.');
    }

    private function generateReferenceNo()
    {
        $dashboardModel = new DashboardModel();
        $datePrefix = date('Ymd');

        $lastDoc = $dashboardModel->orderBy('id', 'DESC')->first();
        $lastRefNo = $lastDoc ? $lastDoc['reference_no'] : null;

        $sequence = 1;

        if ($lastRefNo && strlen($lastRefNo) >= 12) {
            $lastSequenceStr = substr($lastRefNo, -4);
            if (is_numeric($lastSequenceStr)) {
                $sequence = intval($lastSequenceStr) + 1;
            }
        }

        return $datePrefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function getDocumentByQril()
    {
        try {
            $qril = $this->request->getGet('qril');

            $dashboardModel = new \App\Models\DashboardModel();
            $historyModel = new \App\Models\HistoryModel();

            $doc = $dashboardModel->asArray()->where('qril_no', $qril)->first();

            if ($doc) {
                $response = [
                    'docId'          => $doc['qril_no'] ?? '',
                    'subject'        => $doc['subject'] ?? '',
                    'typeId'   => $doc['docu_type_id'] ?? $doc['type_id'] ?? null,
                    'sourceId' => $doc['docu_source_id'] ?? $doc['source_id'] ?? null,
                    'officeId' => $doc['origin_office_id'] ?? $doc['docu_office_id'] ?? $doc['office_id'] ?? '',
                    'attachment'     => $doc['attachment'] ?? null,
                    'externalOffice' => $doc['external_office'] ?? null,
                ];

                $latestHistory = $historyModel->asArray()
                    ->where('docu_id', $doc['id'])
                    ->orderBy('id', 'DESC')
                    ->first();

                $response['concernedStaff'] = $latestHistory ? ($latestHistory['concerned_staff'] ?? '') : '';

                return $this->response->setJSON($response);
            } else {
                return $this->response->setStatusCode(204);
            }
        } catch (\Exception $e) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Database Crash: ' . $e->getMessage()
            ]);
        }
    }

    public function getNextReferenceNumber()
    {
        $nextRef = $this->generateReferenceNo();
        return $this->response->setBody($nextRef);
    }

    private function getColumnName($model, $preferred, $fallback)
    {
        $db = \Config\Database::connect();
        return $db->fieldExists($preferred, $model->table) ? $preferred : $fallback;
    }

    private function deleteFile($fileName)
    {
        if (empty($fileName)) {
            return;
        }

        $filePath = FCPATH . 'uploads/' . $fileName;

        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    // ========================================================================
    // 1. ARTA, ALERTS, & DATE HELPERS
    // ========================================================================

    private function calculateArtaDueDate($startDateStr, $processingDays)
    {
        $current = strtotime($startDateStr);
        $holidays = ['01-01', '04-09', '05-01', '06-12', '08-21', '11-30', '12-08', '12-25', '12-30'];
        $addedDays = 0;

        while ($addedDays < $processingDays) {
            $current += 86400; // Add 1 day
            $dayOfWeek = date('N', $current); // 1 = Mon, 5 = Fri, 6 = Sat, 7 = Sun
            $monthDay = date('m-d', $current);

            if ($dayOfWeek < 6 && !in_array($monthDay, $holidays)) {
                $addedDays++;
            }
        }
        return date('Y-m-d', $current);
    }

    private function calculateWorkingDays($startDateStr, $endDateStr)
    {
        if (empty($startDateStr) || empty($endDateStr)) return 0;

        $start = strtotime($startDateStr);
        $end = strtotime($endDateStr);
        if ($start > $end) return 0;

        $holidays = ['01-01', '04-09', '05-01', '06-12', '08-21', '11-30', '12-08', '12-25', '12-30'];
        $workingDays = 0;

        $current = $start + 86400;
        while ($current <= $end) {
            $dayOfWeek = date('N', $current);
            $monthDay = date('m-d', $current);

            if ($dayOfWeek < 6 && !in_array($monthDay, $holidays)) {
                $workingDays++;
            }
            $current += 86400;
        }
        return $workingDays;
    }

    public function getArtaAlerts()
    {
        $userId = session()->get('user_id');
        if (!$userId) return $this->response->setJSON(['total' => 0]);

        $isBoss = ($userId == 26);
        $activeOfficeId = session()->get('activeOfficeId') ?? session()->get('office_id');

        $db = \Config\Database::connect();
        $builder = $db->table('view_list_docu_history')
            ->where('history_id IN (SELECT MAX(history_id) FROM view_list_docu_history GROUP BY document_id)', null, false);

        if (!$isBoss && $activeOfficeId) {
            $builder->groupStart()
                ->where('current_office', $activeOfficeId)
                ->orWhere('office_id', $activeOfficeId)
                ->groupEnd();
        }

        $allLatest = $builder->get()->getResultArray();
        $today = date('Y-m-d');

        $dueTodayCount = 0;
        $overdueCount = 0;

        foreach ($allLatest as $h) {
            if (empty($h['due_date']) || $h['if_voided'] == 1 || $h['status_id'] == 3 || $h['action_id'] == 2) {
                continue;
            }

            $dueDate = date('Y-m-d', strtotime($h['due_date']));
            if ($dueDate == $today) {
                $dueTodayCount++;
            } elseif ($dueDate < $today) {
                $overdueCount++;
            }
        }

        return $this->response->setJSON([
            'dueToday' => $dueTodayCount,
            'overdue'  => $overdueCount,
            'total'    => $dueTodayCount + $overdueCount
        ]);
    }

    // ========================================================================
    // 2. OFFICE SWITCHING & HISTORY
    // ========================================================================

    public function switchOffice()
    {
        $newOfficeId = $this->request->getPost('newOfficeId');
        $officePin   = $this->request->getPost('officePin');

        if ($officePin !== '1234') {
            return redirect()->to('/dashboard')->with('error', 'Invalid PIN code for the selected office.');
        }

        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');

        $officeModel = new OfficeModel();
        $actingOffice = $officeModel->find($newOfficeId);

        if ($actingOffice) {
            session()->set('activeOfficeId', $actingOffice['id']);
            session()->set('activeOfficeName', $actingOffice['office']);

            $db = \Config\Database::connect();
            $db->table('tbl_data_user_history')->insert([
                'user_id' => $userId,
                'temporary_office_id' => $actingOffice['id'],
                'switched_at' => date('Y-m-d H:i:s')
            ]);

            return redirect()->to('/dashboard')->with('success', 'You are now acting on behalf of: ' . $actingOffice['office']);
        }
        return redirect()->to('/dashboard');
    }

    public function getMyOfficeHistory()
    {
        $userId = session()->get('user_id');
        if (!$userId) return $this->response->setStatusCode(401);

        try {
            $officeModel = new OfficeModel();
            $officeTable = $officeModel->table;

            $db = \Config\Database::connect();
            $historyList = $db->table('tbl_data_user_history')
                ->select("{$officeTable}.office as officeName, tbl_data_user_history.switched_at as switchedAt")
                ->join($officeTable, "{$officeTable}.id = tbl_data_user_history.temporary_office_id")
                ->where('tbl_data_user_history.user_id', $userId)
                ->orderBy('tbl_data_user_history.switched_at', 'DESC')
                ->get()->getResultArray();

            $response = [];
            foreach ($historyList as $h) {
                $response[] = [
                    'officeName' => $h['officeName'],
                    'switchedAt' => date('M d, Y h:i A', strtotime($h['switchedAt']))
                ];
            }
            return $this->response->setJSON($response);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(['error' => $e->getMessage()]);
        }
    }

    // ========================================================================
    // 3. SEARCH EXISTING (AJAX)
    // ========================================================================

    public function searchExistingDocuments()
    {
        $subject        = $this->request->getGet('subject');
        $dashboardModel = new DashboardModel();
        $officeModel    = new OfficeModel();

        $docTable    = $dashboardModel->table;
        $officeTable = $officeModel->table;
        $qrilCol     = $this->getColumnName($dashboardModel, 'doc_id', 'qril_no');
        $sourceCol   = $this->getColumnName($dashboardModel, 'source_id', 'docu_source_id');
        $officeCol   = $this->getColumnName($dashboardModel, 'office_id', 'origin_office_id');
        $typeCol     = $this->getColumnName($dashboardModel, 'type_id', 'docu_type_id');

        $existingDocs = $dashboardModel->builder()
            ->select("{$docTable}.id, {$docTable}.subject as subject, {$docTable}.{$qrilCol} as qrilNo, {$docTable}.{$sourceCol} as sourceId, {$docTable}.external_office as externalOffice, {$officeTable}.id as senderId, {$officeTable}.office as senderName, {$docTable}.{$typeCol} as docTypeId")
            ->join($officeTable, "{$officeTable}.id = {$docTable}.{$officeCol}", 'left')
            ->like("{$docTable}.subject", $subject)
            ->limit(10)
            ->get()->getResultArray();

        return $this->response->setJSON($existingDocs);
    }

    // ========================================================================
    // 4. ADMIN SYSTEM USAGE
    // ========================================================================

    public function getSystemUsagePage()
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');

        $userModel = new UserModel();
        $currentUser = $userModel->find($userId);

        if ($userId != 17 && empty($currentUser['can_view_system_usage'])) {
            return redirect()->to('/dashboard');
        }

        $officeModel  = new OfficeModel();
        $historyModel = new \App\Models\HistoryModel();

        $officeTable  = $officeModel->table;
        $historyTable = $historyModel->table;
        $createdAtCol = $this->getColumnName($historyModel, 'created_at', 'history_created_at');

        $db = \Config\Database::connect();
        $rawStats = $db->query("
            SELECT 
                o.office,
                SUM(CASE WHEN DATE(h.{$createdAtCol}) = CURDATE() THEN 1 ELSE 0 END) as daily,
                SUM(CASE WHEN YEARWEEK(h.{$createdAtCol}, 1) = YEARWEEK(CURDATE(), 1) THEN 1 ELSE 0 END) as weekly,
                SUM(CASE WHEN MONTH(h.{$createdAtCol}) = MONTH(CURDATE()) AND YEAR(h.{$createdAtCol}) = YEAR(CURDATE()) THEN 1 ELSE 0 END) as monthly,
                SUM(CASE WHEN YEAR(h.{$createdAtCol}) = YEAR(CURDATE()) THEN 1 ELSE 0 END) as yearly,
                COUNT(h.id) as total
            FROM {$officeTable} o
            LEFT JOIN {$historyTable} h ON o.id = h.current_office
            GROUP BY o.id, o.office
            ORDER BY o.office ASC
        ")->getResultArray();

        $data = [
            'currentUser'      => $currentUser,
            'stats'            => $rawStats,
            'offices'          => $officeModel->findAll(),
            'activeOfficeId'   => session()->get('activeOfficeId') ?? $currentUser['office_id'],
            'activeOfficeName' => session()->get('activeOfficeName') ?? ''
        ];

        return view('systemusage_view', $data);
    }

    public function getFilteredSystemUsage()
    {
        $userId = session()->get('user_id');
        $userModel = new UserModel();
        $currentUser = $userModel->find($userId);

        if (!$userId || ($userId != 17 && empty($currentUser['can_view_system_usage']))) {
            return $this->response->setStatusCode(403);
        }

        $timeframe = $this->request->getGet('timeframe');
        $month     = $this->request->getGet('month');
        $year      = $this->request->getGet('year') ?: date('Y');
        $week      = $this->request->getGet('week');

        $officeModel  = new OfficeModel();
        $historyModel = new \App\Models\HistoryModel();

        $officeTable  = $officeModel->table;
        $historyTable = $historyModel->table;
        $createdAtCol = $this->getColumnName($historyModel, 'created_at', 'history_created_at');

        $db = \Config\Database::connect();
        $builder = $db->table("{$officeTable} o")
            ->select('o.office, COUNT(h.id) as count')
            ->join("{$historyTable} h", 'o.id = h.current_office', 'left')
            ->groupBy('o.id, o.office')
            ->orderBy('o.office', 'ASC');

        if ($timeframe === 'daily') {
            $builder->where("DATE(h.{$createdAtCol})", date('Y-m-d'));
        } elseif ($timeframe === 'weekly' && $week) {
            $builder->where("YEARWEEK(h.{$createdAtCol}, 1) =", $year . str_pad($week, 2, '0', STR_PAD_LEFT), false);
        } elseif ($timeframe === 'monthly' && $month) {
            $builder->where("MONTH(h.{$createdAtCol})", $month)->where("YEAR(h.{$createdAtCol})", $year);
        } elseif ($timeframe === 'yearly') {
            $builder->where("YEAR(h.{$createdAtCol})", $year);
        }

        return $this->response->setJSON($builder->get()->getResultArray());
    }

    // ========================================================================
    // 5. PRINT HISTORY
    // ========================================================================

    public function getDocumentHistoryForPrint()
    {
        $docuId = $this->request->getGet('id');
        $viewHistoryModel = new ViewHistoryModel();

        $historyViews = $viewHistoryModel->where('document_id', $docuId)
            ->orderBy('received_at', 'ASC')
            ->findAll();

        $dashboardModel = new DashboardModel();
        $masterDoc = $dashboardModel->find($docuId);

        $docData = [
            'processingDays' => !empty($masterDoc['processing_days']) ? $masterDoc['processing_days'] . " Days" : "N/A",
            'dueDate' => !empty($masterDoc['due_date']) ? date('M d, Y', strtotime($masterDoc['due_date'])) : "N/A"
        ];

        $historyList = [];

        if (!empty($historyViews)) {
            $firstRow = $historyViews[0];
            $sourceId = $firstRow['docu_source_id'] ?? 0;

            $docData['source'] = ($sourceId == 1) ? "Internal" : (($sourceId == 2) ? "External" : "");
            $docData['externalReceivedDate'] = ($sourceId == 2 && !empty($firstRow['received_at'])) ? date('m/d/Y h:i A', strtotime($firstRow['received_at'])) : "N/A";
            $docData['typeId'] = $firstRow['docu_type_id'] ?? "0";
            $docData['type'] = $firstRow['type'] ?? "";

            $docData['originatingOffice'] = ($sourceId == 2) ? ($firstRow['external_office'] ?? "") : ($firstRow['office'] ?? "");
            $docData['dateOfDocument'] = !empty($firstRow['created_at']) ? date('m/d/Y h:i A', strtotime($firstRow['created_at'])) : "";
            $docData['qrilNo'] = $firstRow['qril_no'] ?? "";
            $docData['subject'] = $firstRow['subject'] ?? "";
            $docData['attachments'] = (!empty($firstRow['attachment'])) ? "Yes" : "None";

            foreach ($historyViews as $log) {
                $row = [];
                $row['inDateTime'] = !empty($log['received_at']) ? date('m/d/Y h:i A', strtotime($log['received_at'])) : "";
                $row['office'] = $log['current_office_name'] ?? "";
                $row['outDateTime'] = !empty($log['outgoing_dt']) ? date('m/d/Y h:i A', strtotime($log['outgoing_dt'])) : "";

                $days = 0;
                if (!empty($log['received_at']) && !empty($log['outgoing_dt'])) {
                    $days = $this->calculateWorkingDays($log['received_at'], $log['outgoing_dt']);
                } elseif (!empty($log['received_at'])) {
                    $days = $this->calculateWorkingDays($log['received_at'], date('Y-m-d H:i:s'));
                }

                $row['durationDays'] = $days;
                $row['name'] = $log['concerned_staff'] ?? "";
                $row['remarks'] = $log['remarks'] ?? "";

                $historyList[] = $row;
            }
        }

        return $this->response->setJSON([
            'docData' => $docData,
            'historyData' => $historyList
        ]);
    }
}
