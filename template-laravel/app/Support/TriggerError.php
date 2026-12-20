<?php

namespace App\Support;

use PDOException;

// US11: os triggers recusam com mensagens como 'BR05: Insufficient available credit balance.'
// Esta classe troca-as por texto que o utilizador percebe.
class TriggerError
{
    private const MESSAGES = [
        'Bidder has an active block at bid timestamp.' => 'Your account is blocked, so you cannot place bids.',
        'Bids can only be placed on Active auctions.' => 'This auction is not accepting bids.',
        'Bid timestamp must be between auction start_date and end_date.' => 'This auction has not started yet or has already ended.',
        'An auction owner cannot bid on their own auction.' => 'You cannot bid on your own auction.',
        'Bidder cannot outbid themselves.' => 'You already have the highest bid on this auction.',
        'Bid must exceed the previous highest bid by at least min_increment.' => 'Your bid must be at least the current price plus the minimum increment.',
        'First bid must be >= starting_price.' => 'The first bid must be at least the starting price.',
        'Insufficient available credit balance.' => 'You do not have enough credits for this bid.',
        'Owner has an active block at start_date.' => 'Your account is blocked, so you cannot publish auctions.',
        'Non-draft auctions must have at least 1 image.' => 'Add at least one image before publishing the auction.',
        'last_edit_date must be earlier than the timestamp of every bid.' => 'This auction already has bids, so it can no longer be edited.',
        'Cannot edit auction details after bids have been placed.' => 'This auction already has bids, so it can no longer be edited.',
        'Owner cannot cancel an auction that already has bids.' => 'You cannot cancel an auction that already has bids.',
        'Auction must be Closed to submit a rating.' => 'You can only rate the seller after the auction ends.',
        'Only the auction winner (and not the owner) can rate the sale.' => 'Only the winner of the auction can rate the seller.',
        'Reviewer has an active block at rating date.' => 'Your account is blocked, so you cannot rate sellers.',
        'Asker cannot be the auction owner.' => 'You cannot ask questions on your own auction.',
        'Asker has an active block at question_date.' => 'Your account is blocked, so you cannot ask questions.',
        'Auction owner has an active block at answer_date.' => 'Your account is blocked, so you cannot answer questions.',
        'A user cannot report themselves.' => 'You cannot report yourself.',
        'An auction owner cannot report their own auction.' => 'You cannot report your own auction.',
        'Cannot delete account while owning Active auctions.' => 'You cannot delete your account while you have active auctions.',
        'Cannot delete account while holding the highest bid on an Active auction.' => 'You cannot delete your account while you hold the highest bid on an active auction.',
        'Cannot delete account with Held or Disputed escrow.' => 'You cannot delete your account while a payment is held or disputed.',
    ];

    // SQLSTATE dos RAISE EXCEPTION dos triggers
    public static function is(PDOException $e): bool
    {
        return (string) $e->getCode() === 'P0001';
    }

    // 'BR05: Insufficient ...' -> 'BR05' (ou null se a mensagem não tiver regra)
    public static function rule(PDOException $e): ?string
    {
        preg_match('/^(BR\d+)/', self::raw($e), $matches);

        return $matches[1] ?? null;
    }

    public static function message(PDOException $e): string
    {
        $text = preg_replace('/^BR\d+(\/BR\d+)?:\s*/', '', self::raw($e));

        return self::MESSAGES[$text] ?? ($text !== '' ? $text : 'The operation was rejected.');
    }

    // A primeira linha depois de 'ERROR:' tem o texto do RAISE EXCEPTION
    private static function raw(PDOException $e): string
    {
        $info = $e->errorInfo[2] ?? $e->getMessage();
        preg_match('/ERROR:\s+([^\n]+)/', $info, $matches);

        return trim($matches[1] ?? '');
    }
}
