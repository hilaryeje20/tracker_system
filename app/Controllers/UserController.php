<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\OfficeModel;
use App\Controllers\BaseController;

class UserController extends BaseController
{
    protected $userModel;
    protected $officeModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->officeModel = new OfficeModel();
    }

    /**
     * POST /admin/toggle-access - AJAX endpoint to toggle user permissions
     */
    public function toggleAccess()
    {
        $adminId = session()->get('user_id');

        // Security Check: Only User 17 can toggle access
        if ($adminId != 17) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $userId = $this->request->getPost('userId');
        $tab    = $this->request->getPost('tab');

        // PHP interprets string "true"/"false" from AJAX, so we cast it to 1 or 0 for MySQL
        $status = ($this->request->getPost('status') === 'true' || $this->request->getPost('status') == '1') ? 1 : 0;

        $targetUser = $this->userModel->find($userId);
        if ($targetUser) {
            $updateData = [];

            // Map the frontend tab names to your database columns
            if ($tab === 'usage') {
                $updateData['can_view_system_usage'] = $status;
            } elseif ($tab === 'users') {
                $updateData['can_view_user_list'] = $status;
            } elseif ($tab === 'register') {
                $updateData['can_register_users'] = $status;
            }

            if (!empty($updateData)) {
                $this->userModel->update($userId, $updateData);
            }

            return $this->response->setJSON(['success' => true]);
        }

        return $this->response->setStatusCode(400)->setJSON(['error' => 'User not found']);
    }

    /**
     * AJAX endpoint: Checks if an employee number is already taken
     */
    public function checkEmployeeNoExists()
    {
        $employeeNo = $this->request->getGet('employeeNo');
        // Looks up the record in your user table
        $exists = $this->userModel->where('employee_no', $employeeNo)->first() ? true : false;

        return $this->response->setJSON($exists);
    }

    /**
     * GET /register - Shows user registration dashboard layout
     */
    public function register()
    {
        // 1. Session Check
        $userId = session()->get('user_id');
        if (!$userId) {
            return redirect()->to('/login');
        }

        // 2. 👑 SECURITY GUARD: Check if Admin (User ID 17)
        if ($userId != 17) {
            return redirect()->to('/dashboard'); // Falls back from documentList
        }

        $data = [
            'offices' => $this->officeModel->findAll(),
            'users'   => $this->userModel->findAll(),
        ];

        return view('register_view', $data);
    }

    /**
     * POST /register - Processes new account creation
     */
    public function storeRegistration()
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');
        if ($userId != 17) return redirect()->to('/dashboard');

        // Capture post array payloads safely
        $userData = [
            'employee_no'    => $this->request->getPost('employee_no'),
            'first_name'     => $this->request->getPost('first_name'),
            'last_name'      => $this->request->getPost('last_name'),
            'office_id'      => $this->request->getPost('office_id'),
            // 🔐 Secure hash handling replacement for BCryptPasswordEncoder
            'passkey'        => password_hash($this->request->getPost('passkey'), PASSWORD_BCRYPT),
            'created_at'     => date('Y-m-d H:i:s')
        ];

        $this->userModel->insert($userData);
        return redirect()->to('/users');
    }

    /**
     * GET /login - Handles custom route rendering and session logging clear-out
     */
    public function loginPage()
    {
        // Spring Security handles logouts automatically if an active token logs back in. 
        // We replicate that session clearing logic here:
        if (session()->get('user_id')) {
            session()->destroy();
            return redirect()->to('/login?logout');
        }

        $data = [
            'offices' => $this->officeModel->findAll(),
            'users'   => $this->userModel->findAll()
        ];

        return view('login_view', $data);
    }

    /**
     * GET /users - Displays the interactive pagination management list
     */
    public function listUsers()
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');
        if ($userId != 17) return redirect()->to('/dashboard');

        $query   = $this->request->getGet('query');
        $perPage = 10;

        // 🟢 FIX: Select all user columns, plus the office name from the offices table
        $this->userModel->select('tbl_data_users.*, tbl_ref_offices.office AS office_name');

        // 🟢 FIX: Join the offices table (assuming your foreign key is office_id and primary key is id)
        $this->userModel->join('tbl_ref_offices', 'tbl_ref_offices.id = tbl_data_users.office_id', 'left');

        if (!empty($query)) {
            $this->userModel->like('employee_no', $query);
        }

        $data = [
            'users'       => $this->userModel->paginate($perPage),
            'pager'       => $this->userModel->pager,
            'query'       => $query,
            'currentUser' => $this->userModel->find($userId)
        ];

        return view('user_view', $data);
    }

    /**
     * GET /users/(:num)/change-password - Renders targeted password modification view
     */
    public function showChangePasswordForm($id)
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');
        if ($userId != 17) return redirect()->to('/dashboard');

        $user = $this->userModel->find($id);
        if (!$user) {
            return redirect()->to('/users')->with('error', 'User matching ID reference target not found.');
        }

        return view('changepassword_view', ['user' => $user]);
    }

    /**
     * POST /users/(:num)/change-password - 🟢 SECURED ACCOUNT CREDENTIAL OVERRIDE
     */
    public function changePassword($id)
    {
        $userId = session()->get('user_id');
        if (!$userId) return redirect()->to('/login');
        if ($userId != 17) return redirect()->to('/dashboard');

        $newPassword     = $this->request->getPost('newPassword');
        $confirmPassword = $this->request->getPost('confirmPassword');

        if ($newPassword !== $confirmPassword) {
            return redirect()->to("/users/{$id}/change-password")->with('error', 'New passwords do not match.');
        }

        $userData = [
            'passkey' => password_hash($newPassword, PASSWORD_BCRYPT)
        ];

        $this->userModel->update($id, $userData);

        return redirect()->to('/users')->with('success', 'Password changed successfully.');
    }
}
