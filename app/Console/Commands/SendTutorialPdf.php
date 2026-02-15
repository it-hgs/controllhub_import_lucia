<?php

namespace App\Console\Commands;

use App\Filament\Pages\TutorialImport;
use App\Mail\TutorialPdfMail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTutorialPdf extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tutorial:send-pdf {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and send Tutorial Import PDF to specified email';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        $this->info('Generating PDF...');
        
        $tutorial = new TutorialImport();
        $steps = $tutorial->getSteps();
        $faqs = $tutorial->getFaqs();
        
        $pdf = Pdf::loadView('pdf.tutorial-import', compact('steps', 'faqs'));
        $pdf->setPaper('a4');
        $pdfContent = $pdf->output();
        
        $this->info("Sending email to: {$email}...");
        
        Mail::to($email)->send(new TutorialPdfMail($pdfContent));
        
        $this->info("✅ Email sent successfully to {$email}!");
        
        return Command::SUCCESS;
    }
}
