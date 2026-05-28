<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Google\Client as GoogleClient;
use Google\Service\Gmail;
use Illuminate\Support\Facades\Log;

class GmailExportController extends Controller
{
    private function getGmailService()
    {
        $user = Auth::user();
        
        $client = new GoogleClient();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setAccessToken($user->access_token);
        
        if ($client->isAccessTokenExpired()) {
            if ($user->refresh_token) {
                $client->refreshToken($user->refresh_token);
                $newToken = $client->getAccessToken();
                $user->update([
                    'access_token' => $newToken['access_token'],
                    'token_expires_at' => now()->addSeconds($newToken['expires_in']),
                ]);
            } else {
                throw new \Exception('Token expired. Please re-authenticate.');
            }
        }
        
        return new Gmail($client);
    }
    
    private function getEmailBody($message)
    {
        $payload = $message->getPayload();
        $body = '';
        
        if (isset($payload['body']['data'])) {
            $body = base64_decode(strtr($payload['body']['data'], '-_', '+/'));
        } elseif (isset($payload['parts'])) {
            foreach ($payload['parts'] as $part) {
                if ($part['mimeType'] === 'text/plain' && isset($part['body']['data'])) {
                    $body = base64_decode(strtr($part['body']['data'], '-_', '+/'));
                    break;
                }
            }
        }
        
        $body = strip_tags($body);
        $body = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim($body);
    }
    
    private function getHeaderValue($headers, $name)
    {
        foreach ($headers as $header) {
            if ($header['name'] === $name) {
                return $header['value'];
            }
        }
        return '';
    }
    
    public function export(Request $request)
    {
        $request->validate([
            'target_email' => 'required|email'
        ]);
        
        try {
            $service = $this->getGmailService();
            $user = Auth::user();
            $targetEmail = $request->target_email;
            
            $query = "from:{$targetEmail} OR to:{$targetEmail}";
            $messages = [];
            $pageToken = null;
            
            do {
                $response = $service->users_messages->listUsersMessages('me', [
                    'q' => $query,
                    'maxResults' => 100,
                    'pageToken' => $pageToken
                ]);
                
                foreach ($response->getMessages() as $messageRef) {
                    $message = $service->users_messages->get('me', $messageRef->getId(), ['format' => 'full']);
                    
                    $headers = $message->getPayload()->getHeaders();
                    
                    $messages[] = [
                        'subject' => $this->getHeaderValue($headers, 'Subject'),
                        'from' => $this->getHeaderValue($headers, 'From'),
                        'to' => $this->getHeaderValue($headers, 'To'),
                        'date' => $this->getHeaderValue($headers, 'Date'),
                        'body' => $this->getEmailBody($message),
                        'thread_id' => $message->getThreadId()
                    ];
                }
                
                $pageToken = $response->getNextPageToken();
            } while ($pageToken);
            
            usort($messages, function($a, $b) {
                return strtotime($a['date']) - strtotime($b['date']);
            });
            
            $jsonData = [
                'owner_email' => $user->email,
                'target_email' => $targetEmail,
                'export_date' => now()->toDateTimeString(),
                'total_messages' => count($messages),
                'messages' => $messages
            ];
            
            $filename = "conversation_" . preg_replace('/[^a-zA-Z0-9]/', '_', $user->email) . ".json";
            
            return response()->json($jsonData, 200, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => "attachment; filename=\"{$filename}\""
            ]);
            
        } catch (\Exception $e) {
            Log::error('Gmail Export Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to fetch emails: ' . $e->getMessage());
        }
    }
}
