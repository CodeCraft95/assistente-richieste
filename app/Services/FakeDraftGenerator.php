<?php

namespace App\Services;

use App\Contracts\DraftGenerator;
use App\Contracts\GeneratedDraft;

final class FakeDraftGenerator implements DraftGenerator
{
    public function generate(string $workType, string $message): GeneratedDraft
    {
        $suggestion = $workType === 'altro' ? $this->suggestWorkType($message) : $workType;

        [$summary, $questions] = match ($suggestion) {
            'sito_nuovo' => [
                'Il cliente desidera un nuovo sito.',
                ['A chi si rivolge il sito?', 'Quali pagine vorrebbe includere?', 'Ha già testi, immagini e logo?'],
            ],
            'modifica' => [
                'Il cliente vorrebbe intervenire su un sito esistente.',
                ['Qual è l’indirizzo del sito?', 'Quali pagine o funzioni vorrebbe modificare?', 'Quale risultato si aspetta?'],
            ],
            'e-commerce' => [
                'La richiesta riguarda un negozio online.',
                ['Quali prodotti vorrebbe vendere?', 'Quanti articoli prevede di inserire?', 'Quali metodi di pagamento vorrebbe offrire?'],
            ],
            default => [
                'Il cliente ha chiesto informazioni su un progetto da definire.',
                ['Qual è l’obiettivo principale del progetto?', 'Ha un esempio o del materiale da condividere?'],
            ],
        };

        $topic = $this->recognizeTopic($message);
        if ($topic !== null) {
            $summary .= ' '.$topic['detail'];
            $questions[] = $topic['question'];
        }

        $body = "Buongiorno,\n\ngrazie per averci contattato. Per capire meglio la sua richiesta, avrei alcune domande.\n\n"
            .implode("\n", $questions)."\n\nGrazie per le informazioni.\nCordiali saluti";

        return new GeneratedDraft($summary, $suggestion, $questions, $body);
    }

    /** @return array{detail: string, question: string}|null */
    private function recognizeTopic(string $message): ?array
    {
        return match (true) {
            (bool) preg_match('/\b(telefono|smartphone|mobile)\b/iu', $message) => [
                'detail' => 'Il messaggio riguarda l’uso da telefono.',
                'question' => 'Quali operazioni vorrebbe rendere più semplici da telefono?',
            ],
            (bool) preg_match('/\b(spedizion[ei]|consegna dei prodotti)\b/iu', $message) => [
                'detail' => 'Tra i temi indicati ci sono le spedizioni.',
                'question' => 'In quali zone vorrebbe spedire i prodotti?',
            ],
            (bool) preg_match('/\b(contatti|modulo)\b/iu', $message) => [
                'detail' => 'La richiesta include la gestione dei contatti.',
                'question' => 'Come preferisce essere contattato dai visitatori?',
            ],
            (bool) preg_match('/\b(prenotazion[ei]|appuntamenti)\b/iu', $message) => [
                'detail' => 'Il cliente menziona le prenotazioni.',
                'question' => 'Come gestisce oggi le prenotazioni?',
            ],
            default => null,
        };
    }

    private function suggestWorkType(string $message): string
    {
        return match (true) {
            (bool) preg_match('/\b(e-?commerce|negozio online|carrello|vendere online)\b/iu', $message) => 'e-commerce',
            (bool) preg_match('/\b(modificare|aggiornare|correggere|sito esistente)\b/iu', $message) => 'modifica',
            (bool) preg_match('/\b(nuovo sito|sito nuovo|creare un sito)\b/iu', $message) => 'sito_nuovo',
            default => 'altro',
        };
    }
}
