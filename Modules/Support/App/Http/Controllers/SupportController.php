<?php

namespace Modules\Support\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Panel\App\Models\User;
use Modules\Support\App\Models\TicketAttachment;
use Modules\Support\App\Models\Tickets;
use Modules\Support\App\Models\TicketsReplies;
use Monolog\Handler\IFTTTHandler;

class SupportController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(){
        $user_id = auth()->user()->id;
        $tickets = Tickets::where('user_id' , $user_id)->get();
        return \response()->json($tickets);
    }
    public function newTicket(Request $request)
    {
        $user_id = auth()->user()->id;
        $ticket = Tickets::create([
            'user_id' => $user_id,
            'department' => $request->department,
            'priority' => $request->priority,
            'subject' => $request->subject,
        ]);
        if ($ticket){
            $chat = TicketsReplies::create([
                'ticket_id' => $ticket->id,
                'message' => $request->message,
            ]);
            if ($request->attachment){
                TicketAttachment::create([
                    'ticket_id' => $ticket->id,
                    'ticket_reply_id' => $chat->id,
                    'path' => $request->attachment,
                ]);
            }
            return \response()->json(['status' => 'success']);
        } else {
            return \response()->json(['status' => 'error']);
        }
    }
    public function fileUpload(Request $request)
    {
        $file = $request->file('image');

        if ($file) {
            $fileName = time() . '.' . $file->getClientOriginalExtension();
            $directoryPath = public_path('/uploads/tickets/');
            if (!file_exists($directoryPath)) {
                mkdir($directoryPath, 0755, true);
            }

            $file->move($directoryPath, $fileName);

            //! Save in DB
            return response()->json(['status' => 'success', 'filePath' => 'uploads/tickets/'. $fileName , 'originalName' => $file->getClientOriginalExtension()]);
        } else {
            return response()->json(['status' => 'error', 'message' => 'فایل یافت نشد. مجددا تلاش فرمایید.']);
        }
    }

    public function chatData($id)
    {
        $data = [];
        $data['messages'] = TicketsReplies::where('ticket_id' , $id)->get();
        $data['ticket'] = Tickets::where('id' , $id)->first();
        $data['user'] = User::select('id','fname','lname')->where('id' , $data['ticket']['user_id'])->first();

        foreach ($data['messages'] as $message) {
            $attachments = TicketAttachment::where('ticket_reply_id', $message->id)->first();
            if ($attachments){
                $fileNames = explode('/' , $attachments->path);
                $name = end($fileNames);
                $message->attachments_path = $attachments->path;
                $message->attachments_name = $name;
            }

        }
        return $data;
    }

    public function newMessage()
    {
        $message = TicketsReplies::create([
            'ticket_id' => request()->ticket_id,
            'message' => request()->message,
        ]);
        if (request()->attachments){
            TicketAttachment::create([
                'ticket_id' => request()->ticket_id,
                'ticket_reply_id' => $message->id,
                'path' => request()->attachments,
            ]);
        }
        if ($message){
            return \response()->json(['status' => 'success']);
        } else {
            return \response()->json(['status' => 'error']);
        }
    }
}
