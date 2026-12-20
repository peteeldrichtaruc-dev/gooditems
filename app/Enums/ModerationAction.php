<?php

namespace App\Enums;

enum ModerationAction: string
{
    case StoreApproved = 'store.approved';
    case StoreRejected = 'store.rejected';
    case ProductUnpublished = 'product.unpublished';
    case CommissionChanged = 'commission.changed';
    case StoreCommissionChanged = 'store.commission_changed';
    case PayoutPaid = 'payout.paid';
    case PayoutDeclined = 'payout.declined';
    case ReviewHidden = 'review.hidden';
    case ProblemDecided = 'problem.decided';
    case StoreSuspended = 'store.suspended';
    case StoreReinstated = 'store.reinstated';
    case UserSuspended = 'user.suspended';
    case UserReinstated = 'user.reinstated';
    case RoleChanged = 'user.role_changed';
    case ShippingDefaultsChanged = 'shipping.defaults_changed';
    case SettlementRecorded = 'settlement.recorded';
    case SettlementVoided = 'settlement.voided';
    case SettlementDetailsChanged = 'settlement.details_changed';
    case CodLimitChanged = 'cod.limit_changed';
    case TwoFactorEnabled = 'user.two_factor_enabled';
    case TwoFactorDisabled = 'user.two_factor_disabled';

    /** Money, settings and accounts: admins only (moderators never see these entries). */
    public function isAdminOnly(): bool
    {
        return in_array($this->group(), ['money', 'users'], true);
    }

    /** The moderation log's filter tabs. */
    public function group(): string
    {
        return match ($this) {
            self::StoreApproved, self::StoreRejected, self::StoreSuspended, self::StoreReinstated => 'stores',
            self::ProductUnpublished => 'products',
            self::ReviewHidden => 'reviews',
            self::ProblemDecided => 'problems',
            self::CommissionChanged, self::StoreCommissionChanged, self::PayoutPaid, self::PayoutDeclined, self::ShippingDefaultsChanged,
            self::SettlementRecorded, self::SettlementVoided, self::SettlementDetailsChanged, self::CodLimitChanged => 'money',
            self::UserSuspended, self::UserReinstated, self::RoleChanged, self::TwoFactorEnabled, self::TwoFactorDisabled => 'users',
        };
    }

    /** @return list<self> */
    public static function inGroup(string $group): array
    {
        return array_values(array_filter(self::cases(), fn (self $a) => $a->group() === $group));
    }

    /** @return list<self> */
    public static function forModerators(): array
    {
        return array_values(array_filter(self::cases(), fn (self $a) => ! $a->isAdminOnly()));
    }

    public function label(): string
    {
        return match ($this) {
            self::StoreApproved => 'Approved the store',
            self::StoreRejected => 'Didn’t approve the store',
            self::ProductUnpublished => 'Unpublished the product',
            self::CommissionChanged => 'Changed the platform commission',
            self::StoreCommissionChanged => 'Changed the store’s commission',
            self::PayoutPaid => 'Paid the payout',
            self::PayoutDeclined => 'Declined the payout',
            self::ReviewHidden => 'Hid the review',
            self::ProblemDecided => 'Decided the problem report',
            self::StoreSuspended => 'Suspended the store',
            self::StoreReinstated => 'Reinstated the store',
            self::UserSuspended => 'Suspended the account',
            self::UserReinstated => 'Reinstated the account',
            self::RoleChanged => 'Changed the role',
            self::ShippingDefaultsChanged => 'Changed the shipping defaults',
            self::SettlementRecorded => 'Recorded a settlement',
            self::SettlementVoided => 'Voided a settlement',
            self::SettlementDetailsChanged => 'Changed where stores pay what they owe',
            self::CodLimitChanged => 'Changed the most a store may owe',
            self::TwoFactorEnabled => 'Turned on two-factor sign-in',
            self::TwoFactorDisabled => 'Turned off two-factor sign-in',
        };
    }
}
