<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\log;
use Illuminate\Support\Facades\Storage;
class UserImportController extends Controller
{
    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|mimes:csv,txt',
        ]);

        $path = $request->file('csv_file')? $request->file('csv_file')->store('imports') : 'users.csv';
        if(!Storage::exists($path)){
            return response()->json(['message' => 'File not found.'], 404);
        }
        $stream = Storage::readStream($path);
        if(!$stream) {
            return response()->json(['message' => 'Could not open file.'], 500);
        }

        $header = null;
        $imported =0;
        $skipped =0;
        $errors = [];
        while (($row = fgetcsv($stream, 1000, ",")) !== false){
            if (!$header) {
                $header = $row;
            } else {
                $data = array_combine($header, $row);
                try {
                    // Basic validation
                    if (empty($data['user_id']) || empty($data['username']) || empty($data['email']) || empty($data['password'])) {
                        $skipped++;
                        continue;
                    }
                    $emailOk = filter_var($data['email'], FILTER_VALIDATE_EMAIL);
                    $usernameOk = preg_match('/^[a-zA-Z0-9_]{3,20}$/', $data['username'] ?? '');
                    $passwordRawOk = strlen($data['password'] ?? '');
                    if (!$emailOk || !$usernameOk || $passwordRawOk === ' ') {
                        $skipped++;
                        $why = ['email'=> $emailOk ? null : 'invalid',
                         'username'=> $usernameOk ? null : 'invalid', 
                         'password'=> $passwordRawOk ? null : 'invalid'];
                        $errors[] = 'Validation failed for user with email ' . ($data['email'] ?? 'unknown') . ': ' . json_encode($why);
                        continue;
                    }

                    // Create user
                    User::updateOrcreate([
                        'user_id' => $data['user_id'],
                        'username' => $data['username'],
                        'email' => $data['email'],
                        'password' => Hash::make($data['password']),
                    ]);
                    $imported++;
                } catch (\Exception $e) {
                    Log::error('Error importing user: ' . $e->getMessage());
                    $errors[] = 'Error importing user with email ' . ($data['email'] ?? 'unknown') . ': ' . $e->getMessage();
                    $skipped++;
                }
            }
            if(is_resource($stream)){
                fclose($stream);
                return response()->json([
                    'message' => 'Import completed.',
                    'imported' => $imported,
                    'skipped' => $skipped,
                    'errors' => $errors,
                ]);
            }
        }

    }
}
