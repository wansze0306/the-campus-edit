# Automated Test Inventory

Generated on 13 Dec 2026 (updated after Final Acceptance Gap Closure) from `phpunit --list-tests` / `php artisan test`. Main suite (SQLite in memory, `php artisan test`): **511 tests**. Isolated MySQL suite (`php artisan test -c phpunit.mysql.xml`, database `campus_event_system_testing` only): **10 tests**.

## Summary

| Area | Owner | Files | Tests |
| --- | --- | --- | --- |
| Unit | Laravel default unit test | 1 | 1 |
| Attendance | Module 3 – Attendance Management (Lee Wen Bin) | 14 | 150 |
| EventManagement | Module 1 – Event Management (Lee Wan Sze) | 14 | 137 |
| EventRegistration | Module 2 – Event Registration (Gan Li Hui) | 11 | 100 |
| Other (Feature root) | Shared / regression | 2 | 3 |
| UserManagement | Module 4 – User Management (Rafael Hon Zhong Hang) | 7 | 53 |
| WebServices | Web Services (provider and consumer tests, all modules) | 8 | 54 |
| **Main suite total** | | 57 | **511** |
| MySQL suite | Module 2 registration + Module 3 attendance concurrency | 3 | 10 |

## Count reconciliation (308 → 492)

| Step | Change | Total |
| --- | --- | --- |
| End of Phase 3 | Baseline | 308 |
| Final acceptance audit | +2 `HomepageRegistrationLinkTest` (`test_student_sees_my_registrations_link_before_profile`, `test_guests_and_non_students_do_not_see_the_link`), +2 `RegistrationHistoryTest` (`test_history_sorts_each_section_as_a_calendar`, `test_profile_panel_lists_most_recent_registrations_first`) | 312 |
| Phase 3.1 | +17 `RegistrationFlowTest` | 329 |
| Phase 3.1 | −1 `RegisterForEventTest`: `test_guest_sees_sign_in_prompt_on_event_page` and `test_signed_in_user_returning_from_login_lands_on_registration_panel` were replaced by `test_guest_sees_register_now_link_to_the_review_page`, because `GET /events/{event}/register` now renders the review page instead of redirecting to the event panel (covered by `RegistrationFlowTest`) | 328 |
| Phase 3.1 | Renamed only (no count change): `CancelRegistrationTest::test_cancel_routes_reject_get_requests` → `test_get_on_the_cancel_url_only_shows_the_confirmation_page`; `CsrfProtectionTest::test_event_page_form_carries_the_session_token` → `test_review_page_form_carries_the_session_token` | 328 |
| Phase 3.1 final acceptance review | +2 `RegistrationQrTest` (`test_verify_page_is_rate_limited`, `test_download_is_refused_to_guests_and_for_cancelled_registrations`) | 330 |
| Phase 4.0 | Changed only (no count change): `EventInformationApiTest::test_index_filters_by_category_organisation_and_date` uses a fixed date | 330 |
| Phase 4.1 | +10 `AttendanceSchemaTest` | 340 |
| Phase 4.2 | +9 `AttendanceRecorderTest`, +13 `ManualAttendanceStrategyTest`, +21 `QrAttendanceStrategyTest` | 383 |
| Phase 4.3 | +17 `AttendanceDashboardTest`, +16 `ManualCheckInTest`, +11 `AttendanceCorrectionTest` | 427 |
| Phase 4.4 | +10 `StudentAttendanceQrTest`, +12 `QrScanHttpTest`, +4 `CancellationAttendanceGuardTest`, +1 `QrAttendanceStrategyTest` (`test_tokens_are_not_issued_before_the_check_in_window_opens`) | 454 |
| Phase 4.5 | +7 `AttendanceInformationApiTest`, +5 `AttendanceServiceClientTest` | 466 |
| Phase 4.6 | +2 `JsQrVendorTest`, +6 `StudentAttendanceExperienceTest` | 474 |
| Phase 4.7 | +10 `AttendanceCsrfTest`, +8 `AttendanceThreatMatrixTest` | 492 |
| Phase 4.7 MySQL | +5 `ParallelAttendanceTest` (SQLite suite unchanged; MySQL suite 5 → 10) | MySQL 10 |
| M1/M2 enhancement | +5 `DuplicateEventTest`, +7 `ParticipantExportTest`; layout/attendance/registration assertions updated | 505 |
| Full System UI/UX Final Polish | Assertion updates only (`HomepageEventsTest` gallery title link, `RegistrationFlowTest` media/KEEP button, `RegistrationQrTest` cancelled page vs nav SVG, QR scan START SCANNING label). Test count unchanged | 505 |
| Full System Interactive UI Fixes | +1 `HomepageEventsTest::test_student_homepage_shows_my_attendance_navigation`; Poster Wall / timezone / nav regex assertions updated for native poster anchors and `aria-label` on `<nav>` | 506 |
| Role-Based Visual Identity | +5 `RoleVisualIdentityTest` | 511 |
| Final Acceptance Gap Closure | Assertion update only: `EventApprovalWorkflowTest::test_action_buttons_follow_the_current_state` expects approval hint + primary **APPROVE AND PUBLISH** label (count unchanged). Browser gaps closed on `campus_event_system_acceptance` | 511 |

## Unit — Laravel default unit test

### `Unit\ExampleTest` (1)

- `test_that_true_is_true`

## Attendance — Module 3 – Attendance Management (Lee Wen Bin)

### `Feature\Attendance\AttendanceCsrfTest` (10)

- `test_attendance_correction_with_valid_token_succeeds`
- `test_attendance_correction_without_token_is_rejected_with_419`
- `test_attendance_qr_refresh_with_valid_token_succeeds`
- `test_attendance_qr_refresh_without_token_is_rejected_with_419`
- `test_manual_check_in_with_valid_token_succeeds`
- `test_manual_check_in_with_wrong_token_is_rejected_with_419`
- `test_manual_check_in_without_token_is_rejected_with_419`
- `test_qr_confirmation_with_valid_token_succeeds`
- `test_qr_confirmation_without_token_is_rejected_with_419`
- `test_registration_cancellation_without_token_is_rejected_with_419`

### `Feature\Attendance\AttendanceCorrectionTest` (11)

- `test_administrator_can_correct`
- `test_already_corrected_check_in_cannot_be_corrected_again`
- `test_attendance_of_another_event_cannot_be_reached_through_this_event`
- `test_authorised_correction_voids_the_record_and_keeps_history`
- `test_correction_form_requires_a_reason`
- `test_correction_outside_the_check_in_window_is_refused`
- `test_other_organisation_cannot_correct`
- `test_participant_can_check_in_again_after_correction`
- `test_reason_is_validated`
- `test_records_page_lists_check_ins_with_a_correct_action`
- `test_students_cannot_correct`

### `Feature\Attendance\AttendanceDashboardTest` (18)

- `test_administrator_can_open_any_event`
- `test_attendance_and_status_filters`
- `test_check_in_time_is_shown_in_malaysia_time`
- `test_dashboard_shows_event_details_and_real_figures`
- `test_event_page_links_to_attendance_for_the_owner`
- `test_guests_are_sent_to_sign_in`
- `test_inactive_organisation_receives_not_found`
- `test_invalid_filters_are_rejected`
- `test_manual_check_in_tab_and_quick_link_target_the_participants_section`
- `test_other_organisation_receives_not_found`
- `test_participant_list_is_paginated_at_25`
- `test_participant_names_are_cached_between_page_views`
- `test_participant_names_come_from_the_user_api_without_other_personal_data`
- `test_registration_api_failure_is_handled_gracefully`
- `test_search_by_participant_name_or_registration_reference`
- `test_students_cannot_open_organiser_pages`
- `test_unpublished_event_shows_a_notice_instead_of_participants`
- `test_user_api_failure_shows_a_placeholder_and_is_not_cached`

### `Feature\Attendance\AttendanceThreatMatrixTest` (8)

- `test_forged_hmac_signature_is_rejected`
- `test_idor_and_guest_access_are_blocked_on_manage_and_student_routes`
- `test_incorrect_signing_secret_is_rejected`
- `test_invalid_format_registration_qr_unknown_and_revoked_tokens_are_rejected`
- `test_modified_nonce_and_expiration_are_rejected`
- `test_replay_expired_and_post_correction_reuse_are_rejected`
- `test_token_for_another_event_is_rejected`
- `test_token_reuse_after_registration_cancellation_is_rejected`

### `Feature\Attendance\AttendanceRecorderTest` (9)

- `test_a_request_cannot_run_on_another_methods_strategy`
- `test_both_strategies_follow_the_common_contract`
- `test_container_injects_both_concrete_strategies`
- `test_for_method_selects_the_injected_strategy_by_its_method`
- `test_recorder_delegates_to_the_selected_strategy`
- `test_recording_without_a_strategy_is_rejected`
- `test_selecting_a_strategy_does_not_change_the_shared_recorder`
- `test_strategies_receive_their_collaborators_from_the_container`
- `test_unknown_method_is_rejected`

### `Feature\Attendance\AttendanceSchemaTest` (10)

- `test_attended_registrations_cannot_be_deleted`
- `test_foreign_keys_are_enforced`
- `test_nonce_hashes_are_unique`
- `test_one_qr_token_can_back_only_one_attendance`
- `test_only_one_current_attendance_per_registration`
- `test_relations_match_the_entity_class_diagram`
- `test_tables_have_the_designed_columns_and_no_event_id`
- `test_times_are_stored_in_utc_and_shown_in_malaysia_time`
- `test_token_usability_follows_consumption_revocation_and_expiry`
- `test_voided_attendances_are_kept_beside_the_current_one`

### `Feature\Attendance\CancellationAttendanceGuardTest` (4)

- `test_cancel_confirmation_page_is_blocked_after_check_in`
- `test_cancellation_is_refused_after_check_in`
- `test_registration_page_hides_cancel_after_check_in`
- `test_successful_cancellation_revokes_unused_attendance_tokens`

### `Feature\Attendance\JsQrVendorTest` (2)

- `test_jsqr_is_vendored_locally_with_apache_licence_files`
- `test_scanner_page_loads_the_local_jsqr_asset_without_a_cdn`

### `Feature\Attendance\ManualAttendanceStrategyTest` (13)

- `test_a_manual_request_needs_a_registration_id`
- `test_a_voided_check_in_allows_a_new_one`
- `test_cancellation_after_the_api_check_is_caught_on_the_locked_row`
- `test_cancelled_registration_is_rejected`
- `test_check_in_window_closes_exactly_when_the_event_ends`
- `test_check_in_window_opens_exactly_sixty_minutes_before_the_start`
- `test_duplicate_check_in_is_rejected`
- `test_early_window_is_configurable`
- `test_locks_event_before_registration`
- `test_records_a_manual_check_in`
- `test_registration_service_outage_is_handled_safely`
- `test_unpublished_event_is_not_eligible`
- `test_unregistered_participant_is_rejected`

### `Feature\Attendance\ManualCheckInTest` (16)

- `test_administrator_can_check_in_for_any_event`
- `test_cancelled_registration_is_rejected`
- `test_check_in_after_the_event_ends_is_rejected`
- `test_check_in_before_the_window_opens_is_rejected`
- `test_duplicate_check_in_is_rejected`
- `test_manual_check_in_succeeds_through_the_strategy`
- `test_other_organisation_cannot_check_in`
- `test_registration_api_failure_is_reported_without_recording`
- `test_registration_id_is_required`
- `test_review_page_explains_why_a_cancelled_registration_cannot_check_in`
- `test_review_page_for_a_registration_of_another_event_is_not_found`
- `test_review_page_shows_participant_event_and_eligibility`
- `test_students_cannot_check_anyone_in_including_themselves`
- `test_success_result_is_shown_on_the_dashboard`
- `test_unpublished_event_is_rejected`
- `test_unregistered_participant_is_rejected`

### `Feature\Attendance\QrAttendanceStrategyTest` (22)

- `test_consumed_nonce_cannot_be_reused_even_after_a_correction`
- `test_consumption_is_rechecked_on_the_locked_token_row`
- `test_expired_token_is_rejected_after_the_ttl`
- `test_failed_insert_rolls_back_the_token_consumption`
- `test_forged_signature_is_rejected`
- `test_key_is_derived_from_app_key_when_no_secret_is_set`
- `test_locks_event_then_registration_then_token`
- `test_modified_nonce_or_expiry_is_rejected`
- `test_payload_is_signed_opaque_and_free_of_personal_data`
- `test_registration_cancelled_after_issue_is_rejected_and_token_kept`
- `test_registration_qr_is_never_accepted_as_attendance`
- `test_replaced_token_is_revoked`
- `test_replayed_token_is_rejected`
- `test_short_explicit_secret_is_refused`
- `test_token_for_another_event_is_rejected`
- `test_token_signed_with_another_secret_is_rejected`
- `test_tokens_are_not_issued_after_the_event_or_after_check_in`
- `test_tokens_are_not_issued_before_the_check_in_window_opens`
- `test_tokens_are_only_issued_to_the_owner_of_an_active_registration`
- `test_ttl_is_configurable`
- `test_unknown_nonce_is_rejected`
- `test_valid_qr_records_attendance_and_consumes_the_token`

### `Feature\Attendance\QrScanHttpTest` (12)

- `test_administrator_can_scan_for_any_event`
- `test_cancelled_registration_is_rejected_without_consuming`
- `test_confirmation_consumes_the_token_once_and_records_qr_attendance`
- `test_confirmation_requires_explicit_confirm_flag`
- `test_expired_unknown_revoked_and_registration_qr_are_rejected`
- `test_forged_and_modified_payloads_are_rejected_on_preview_and_confirm`
- `test_html_confirmation_shows_malaysia_time_flash`
- `test_scanner_page_explains_https_and_manual_fallback`
- `test_simultaneous_reuse_records_only_one_attendance`
- `test_students_and_other_organisations_cannot_use_the_scanner`
- `test_token_for_another_event_is_rejected`
- `test_valid_preview_shows_the_participant_without_consuming_the_token`

### `Feature\Attendance\StudentAttendanceExperienceTest` (6)

- `test_another_student_cannot_open_my_attendance_of_someone_else_via_qr_route`
- `test_attendance_qr_page_shows_event_details_countdown_and_banner_slot`
- `test_guest_is_sent_to_sign_in_for_my_attendance`
- `test_my_attendance_lists_only_the_students_own_records_with_status`
- `test_not_checked_in_registration_shows_attendance_qr_link`
- `test_registration_confirmation_shows_check_in_details_in_malaysia_time`

### `Feature\Attendance\StudentAttendanceQrTest` (10)

- `test_already_checked_in_student_sees_a_clear_message`
- `test_another_student_cannot_open_or_refresh_the_qr_page`
- `test_cancelled_registration_has_no_attendance_qr`
- `test_guest_is_sent_to_sign_in`
- `test_owner_sees_a_signed_attendance_qr_with_countdown_and_malaysia_time`
- `test_payload_contains_no_personal_information`
- `test_qr_is_not_issued_outside_the_check_in_window`
- `test_refresh_issues_a_new_token_and_revokes_the_previous_one`
- `test_registration_page_links_to_the_attendance_qr`
- `test_unpublished_event_has_no_attendance_qr`

## EventManagement — Module 1 – Event Management (Lee Wan Sze)

### `Feature\EventManagement\BannerUploadTest` (7)

- `test_create_form_renders_the_accessible_drag_and_drop_component`
- `test_edit_form_shows_the_current_banner_and_offers_replacement`
- `test_every_accepted_format_is_stored_and_served_from_public_storage`
- `test_unsupported_formats_are_rejected_with_an_english_message`
- `test_the_2_mb_limit_is_enforced_on_the_server`
- `test_images_below_600_by_300_pixels_are_rejected`
- `test_replacing_the_banner_stores_the_new_image_and_deletes_the_old_one`

### `Feature\EventManagement\CategoryManagementTest` (5)

- `test_administrator_can_list_create_update_and_delete_categories`
- `test_category_names_must_be_unique_and_valid`
- `test_category_used_by_events_cannot_be_deleted`
- `test_non_administrators_cannot_manage_categories`
- `test_guests_are_redirected_to_login`

### `Feature\EventManagement\EventApprovalWorkflowTest` (8)

- `test_organiser_submits_and_administrator_approves`
- `test_submission_is_blocked_when_the_user_information_api_cannot_verify_the_organiser`
- `test_rejection_requires_remarks_and_the_organiser_can_resubmit`
- `test_only_administrators_can_approve_reject_or_publish`
- `test_administrator_can_publish_a_draft_directly`
- `test_invalid_transitions_over_http_are_refused`
- `test_cancelling_requires_a_reason_and_is_final`
- `test_action_buttons_follow_the_current_state`

### `Feature\EventManagement\DuplicateEventTest` (5)

- `test_administrator_can_duplicate_an_event_as_draft`
- `test_organiser_can_duplicate_own_organisation_event`
- `test_cross_organisation_duplication_is_rejected`
- `test_students_and_guests_cannot_duplicate`
- `test_manage_show_offers_duplicate_action`

### `Feature\EventManagement\EventCrudTest` (12)

- `test_organiser_creates_a_draft_for_their_own_organisation`
- `test_organiser_cannot_choose_another_organisation`
- `test_administrator_can_create_internal_and_organisation_events`
- `test_organiser_can_view_edit_and_update_a_draft`
- `test_draft_and_rejected_events_can_be_deleted`
- `test_pending_published_and_cancelled_events_cannot_be_edited_or_deleted`
- `test_invalid_event_input_is_rejected`
- `test_capacity_cannot_exceed_the_venue_capacity`
- `test_inactive_categories_and_venues_cannot_be_used`
- `test_a_venue_cannot_be_double_booked`
- `test_dashboard_shows_counts_for_the_organisers_events_only`
- `test_empty_states_are_shown`

### `Feature\EventManagement\EventOwnershipTest` (8)

- `test_organiser_cannot_access_another_organisations_event_by_id`
- `test_event_listing_only_contains_the_organisers_own_events`
- `test_administrator_can_access_every_event`
- `test_students_cannot_reach_event_management`
- `test_guests_are_redirected_to_login`
- `test_organiser_without_an_organisation_cannot_create_events`
- `test_members_of_an_inactive_organisation_lose_access`
- `test_external_organisation_user_manages_only_their_partner_events`

### `Feature\EventManagement\EventSecurityTest` (7)

- `test_stored_script_in_event_fields_is_escaped_everywhere`
- `test_rejection_remarks_are_escaped`
- `test_all_state_changing_forms_include_a_csrf_token`
- `test_event_routes_are_protected_by_csrf_middleware`
- `test_valid_banner_is_stored_with_a_random_name`
- `test_dangerous_or_invalid_uploads_are_rejected`
- `test_replacing_and_removing_a_banner_deletes_the_old_file`

### `Feature\EventManagement\EventStatePatternTest` (24)

- `test_every_status_maps_to_its_own_concrete_state_class`
- `test_new_event_starts_as_draft`
- `test_full_approval_lifecycle_changes_state_and_records_history`
- `test_rejected_event_can_be_edited_and_resubmitted`
- `test_administrator_can_publish_a_draft_directly`
- `test_organiser_cannot_publish_or_approve_even_when_calling_the_state_directly`
- `test_rejection_and_cancellation_require_a_reason`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_invalid_transitions_are_refused_and_leave_the_event_unchanged`
- `test_state_specific_behaviour`
- `test_unknown_status_value_is_rejected`

### `Feature\EventManagement\HomepageEventsTest` (6)

- `test_published_upcoming_events_appear_in_gallery_and_timeline`
- `test_unpublished_past_and_cancelled_events_are_not_shown`
- `test_original_editorial_content_is_kept_when_nothing_is_published`
- `test_homepage_design_features_are_preserved_with_database_events`
- `test_student_homepage_shows_my_attendance_navigation`
- `test_manage_events_link_is_shown_only_to_organisers_and_administrators`

### `Feature\EventManagement\OrganisationManagementTest` (10)

- `test_administrator_can_create_update_and_delete_an_organisation`
- `test_invalid_organisation_input_is_rejected`
- `test_organisation_with_events_cannot_be_deleted`
- `test_member_is_added_after_the_user_information_api_confirms_the_role`
- `test_member_is_not_added_when_the_api_reports_a_different_role`
- `test_member_is_not_added_when_the_user_service_is_unavailable`
- `test_only_matching_roles_can_join_an_organisation`
- `test_administrator_can_remove_a_member_but_not_through_another_organisation`
- `test_type_cannot_change_while_members_are_linked`
- `test_non_administrators_cannot_manage_organisations`

### `Feature\EventManagement\OrganiserVerificationTest` (6)

- `test_event_creation_verifies_the_organiser_through_the_user_information_api`
- `test_event_submission_still_works_after_creation`
- `test_unavailable_service_blocks_creation_with_a_controlled_error`
- `test_rejected_api_credentials_give_a_clear_message_without_exposing_the_key`
- `test_a_role_not_confirmed_by_the_api_blocks_creation`
- `test_the_user_information_api_rejects_invalid_authentication`

### `Feature\EventManagement\PosterWallTest` (9)

- `test_poster_wall_shows_only_published_upcoming_events`
- `test_hardcoded_prototype_events_are_no_longer_on_the_wall`
- `test_few_published_events_repeat_to_fill_all_seven_posters`
- `test_many_published_events_keep_the_seven_poster_layout`
- `test_poster_dates_and_times_are_in_malaysia_time`
- `test_event_banner_is_used_and_original_artwork_is_the_fallback`
- `test_wall_is_decorative_when_nothing_is_published`
- `test_poster_wall_design_and_motion_hooks_are_preserved`
- `test_spotlight_explore_button_opens_the_event_directory`

### `Feature\EventManagement\PublicEventsTest` (19)

- `test_guest_can_access_all_events`
- `test_student_and_every_other_role_can_access_all_events`
- `test_guest_can_view_published_event_details`
- `test_student_can_view_published_event_details`
- `test_draft_pending_rejected_and_cancelled_events_are_not_publicly_listed`
- `test_unpublished_event_details_return_404`
- `test_search_matches_event_names`
- `test_category_filter_shows_only_that_category`
- `test_upcoming_is_the_default_and_all_includes_past_events`
- `test_pagination_works_and_keeps_filters`
- `test_event_times_display_in_malaysia_time`
- `test_invalid_filters_show_an_error_state`
- `test_empty_directory_shows_an_empty_state`
- `test_user_content_is_escaped_and_private_workflow_data_is_never_shown`
- `test_listing_eager_loads_relations_without_n_plus_one_queries`
- `test_management_routes_stay_protected`
- `test_event_details_page_shows_no_registration_availability_badge`
- `test_directory_shows_live_availability_and_homepage_timeline_stays_neutral`
- `test_homepage_explore_events_links_go_to_the_directory`

### `Feature\EventManagement\TimezoneTest` (11)

- `test_malaysia_local_input_is_stored_as_utc`
- `test_editing_keeps_utc_storage_and_prefills_malaysia_time`
- `test_start_and_end_times_display_in_malaysia_time`
- `test_dates_follow_the_malaysia_calendar_day_across_midnight`
- `test_registration_closing_time_displays_in_malaysia_time`
- `test_created_and_updated_timestamps_display_in_malaysia_time`
- `test_approval_history_displays_in_malaysia_time`
- `test_past_malaysia_time_is_rejected_even_if_it_is_still_future_in_utc`
- `test_api_timestamps_are_iso_8601_utc_with_z`
- `test_homepage_shows_malaysia_dates_and_times`
- `test_legacy_conversion_shifts_only_the_recorded_events_and_is_reversible`

### `Feature\EventManagement\VenueManagementTest` (5)

- `test_administrator_can_list_create_update_and_delete_venues`
- `test_invalid_venue_input_is_rejected`
- `test_capacity_cannot_drop_below_an_upcoming_event`
- `test_venue_used_by_events_cannot_be_deleted`
- `test_non_administrators_cannot_manage_venues`

## EventRegistration — Module 2 – Event Registration (Gan Li Hui)

### `Feature\EventRegistration\CancelRegistrationTest` (8)

- `test_student_cancels_own_registration_with_reason`
- `test_cancellation_releases_the_seat_for_another_student`
- `test_cancelling_twice_is_refused`
- `test_cannot_cancel_after_event_has_started`
- `test_another_student_cannot_cancel_someone_elses_registration`
- `test_guest_cannot_cancel`
- `test_cancellation_reason_is_limited_to_255_characters`
- `test_get_on_the_cancel_url_only_shows_the_confirmation_page`

### `Feature\EventRegistration\CsrfProtectionTest` (7)

- `test_registration_without_token_is_rejected_with_419`
- `test_registration_with_wrong_token_is_rejected_with_419`
- `test_cross_site_request_without_token_is_rejected_with_419`
- `test_registration_with_valid_token_succeeds`
- `test_cancellation_without_token_is_rejected_with_419`
- `test_cancellation_with_valid_token_succeeds`
- `test_review_page_form_carries_the_session_token`

### `Feature\EventRegistration\HomepageRegistrationLinkTest` (2)

- `test_student_sees_my_registrations_link_before_profile`
- `test_guests_and_non_students_do_not_see_the_link`

### `Feature\EventRegistration\ParticipantExportTest` (7)

- `test_authorised_export_succeeds_with_expected_columns`
- `test_export_respects_status_filter_and_is_not_paginated`
- `test_guest_student_and_cross_organisation_exports_are_rejected`
- `test_csv_formula_injection_is_prevented`
- `test_invalid_event_id_is_rejected`
- `test_api_name_lookup_failure_is_handled_safely`
- `test_participants_page_shows_export_and_statistics`

### `Feature\EventRegistration\ParticipantListTest` (5)

- `test_owning_organiser_sees_participants`
- `test_status_filter_limits_the_list`
- `test_administrator_sees_participants`
- `test_organiser_of_another_organisation_gets_404`
- `test_students_and_guests_cannot_see_participants`

### `Feature\EventRegistration\RegisterForEventTest` (20)

- `test_guest_cannot_register_and_is_sent_to_login`
- `test_guest_sees_register_now_link_to_the_review_page`
- `test_student_registers_successfully`
- `test_web_service_calls_happen_before_the_transaction`
- `test_student_sees_registration_on_event_page_after_registering`
- `test_duplicate_registration_is_rejected`
- `test_full_event_rejects_registration`
- `test_cancelled_registrations_do_not_take_seats`
- `test_registration_after_deadline_is_rejected`
- `test_registration_after_event_start_is_rejected`
- `test_unpublished_event_cannot_be_registered`
- `test_cancelled_event_cannot_be_registered`
- `test_non_student_accounts_cannot_register`
- `test_user_api_role_is_checked_over_http`
- `test_user_service_unavailable_blocks_registration`
- `test_event_service_unavailable_blocks_registration`
- `test_locked_row_wins_over_stale_event_api_capacity`
- `test_locked_row_wins_over_stale_event_api_deadline`
- `test_locked_row_wins_over_stale_event_api_status`
- `test_student_can_register_again_after_cancelling`

### `Feature\EventRegistration\RegistrationAvailabilityTest` (9)

- `test_open_when_published_before_deadline_with_seats`
- `test_full_when_active_registrations_reach_capacity`
- `test_cancelled_registrations_keep_the_event_open`
- `test_closed_after_deadline_or_once_started`
- `test_past_after_the_event_ended`
- `test_unpublished_events_have_no_availability`
- `test_directory_cards_show_live_badges`
- `test_directory_badge_changes_when_a_seat_is_released`
- `test_event_page_shows_remaining_seats`

### `Feature\EventRegistration\RegistrationChainTest` (11)

- `test_published_handler_passes_published_events_to_the_next_handler`
- `test_published_handler_stops_for_every_unpublished_state`
- `test_deadline_handler_passes_before_the_deadline`
- `test_deadline_handler_stops_after_the_deadline_with_malaysia_time`
- `test_deadline_handler_stops_once_the_event_has_started`
- `test_deadline_handler_allows_events_without_a_deadline_until_they_start`
- `test_duplicate_handler_stops_an_active_duplicate_but_allows_after_cancellation`
- `test_capacity_handler_counts_only_active_registrations`
- `test_builder_links_the_four_handlers_in_order`
- `test_complete_chain_passes_a_valid_request`
- `test_complete_chain_reports_the_first_failing_rule_only`

### `Feature\EventRegistration\RegistrationConcurrencyTest` (5)

- `test_unique_key_blocks_a_second_active_registration`
- `test_unique_key_allows_cancelled_history_rows`
- `test_registration_codes_are_unique_in_the_database`
- `test_last_seat_goes_to_exactly_one_of_many_students`
- `test_registration_and_cancellation_lock_the_event_row`

### `Feature\EventRegistration\RegistrationFlowTest` (17)

- `test_review_page_get_does_not_create_a_registration`
- `test_guest_cannot_open_the_review_page`
- `test_review_page_shows_event_details_account_details_and_policy`
- `test_registration_requires_explicit_confirmation`
- `test_successful_registration_shows_the_success_page`
- `test_qr_and_download_remain_safe`
- `test_success_page_of_a_cancelled_registration_redirects_to_its_record`
- `test_my_registrations_shows_cards_in_the_right_sections`
- `test_registered_student_sees_view_my_registration`
- `test_full_event_cannot_be_reviewed_or_registered`
- `test_every_action_state_is_calculated_from_the_database`
- `test_query_string_cannot_change_the_displayed_action`
- `test_non_students_cannot_open_the_review_page`
- `test_cancellation_requires_confirmation`
- `test_keeping_the_registration_preserves_it`
- `test_cancellation_page_is_refused_for_others_and_after_the_event_starts`
- `test_confirmed_cancellation_releases_capacity_and_keeps_history`

### `Feature\EventRegistration\RegistrationHistoryTest` (6)

- `test_history_groups_upcoming_past_and_cancelled_registrations`
- `test_history_sorts_each_section_as_a_calendar`
- `test_profile_panel_lists_most_recent_registrations_first`
- `test_history_only_lists_own_registrations`
- `test_history_times_are_shown_in_malaysia_time`
- `test_guests_and_non_students_cannot_open_history`

### `Feature\EventRegistration\RegistrationQrTest` (10)

- `test_generated_codes_use_the_documented_format`
- `test_owner_sees_confirmation_with_inline_svg_qr`
- `test_qr_encodes_only_the_public_verification_url`
- `test_cancelled_registration_has_no_qr`
- `test_other_students_get_404_for_someone_elses_confirmation`
- `test_public_verify_page_shows_no_personal_data`
- `test_verify_route_accepts_hyphenated_codes_and_rejects_malformed_ones`
- `test_verify_page_reports_cancelled_registrations`
- `test_verify_page_is_rate_limited`
- `test_download_is_refused_to_guests_and_for_cancelled_registrations`

## Other (Feature root) — Shared / regression

### `Feature\ExampleTest` (1)

- `test_the_application_returns_a_successful_response`

### `Feature\HomepageRegressionTest` (2)

- `test_homepage_keeps_all_editorial_sections`
- `test_events_route_is_the_public_event_directory`

## UserManagement — Module 4 – User Management (Rafael Hon Zhong Hang)

### `Feature\UserManagement\AdminUserManagementTest` (8)

- `test_non_administrators_cannot_access_user_management`
- `test_administrator_can_list_and_filter_users`
- `test_administrator_can_change_another_users_role`
- `test_administrator_cannot_change_own_role`
- `test_role_update_rejects_unknown_role`
- `test_administrator_can_create_each_account_type`
- `test_administrator_accounts_require_a_strong_password`
- `test_create_account_rejects_unknown_account_type`

### `Feature\UserManagement\AuthenticationTest` (10)

- `test_login_and_register_pages_render`
- `test_student_can_register_with_hashed_password_and_student_role`
- `test_public_registration_ignores_submitted_role_fields`
- `test_registration_rejects_weak_password_and_duplicate_email`
- `test_user_can_login_and_logout`
- `test_remember_me_sets_a_remember_token`
- `test_login_fails_with_wrong_password`
- `test_login_is_rate_limited_after_too_many_failed_attempts`
- `test_session_id_is_regenerated_on_login`
- `test_authenticated_users_cannot_open_guest_pages`

### `Feature\UserManagement\RoleVisualIdentityTest` (5)

- `test_login_page_shows_informational_role_cards_without_selection_controls`
- `test_guest_home_and_public_pages_never_show_authenticated_role_identity`
- `test_each_authenticated_role_sees_matching_icon_label_and_welcome_header`
- `test_profile_shows_role_identity_and_rejects_self_role_change`
- `test_role_presentation_uses_eloquent_role_identifiers_not_hardcoded_ids`

### `Feature\UserManagement\HomepageNavigationTest` (9)

- `test_guest_sees_sections_sign_in_and_explore_events`
- `test_sign_in_page_links_to_registration`
- `test_student_sees_sections_profile_and_log_out_only`
- `test_non_administrator_roles_never_see_user_management`
- `test_administrator_sees_sections_user_management_profile_and_log_out`
- `test_hero_explore_events_button_remains_for_signed_in_users`
- `test_logout_form_uses_post_with_csrf_token`
- `test_administrator_can_access_admin_users_and_student_gets_403`
- `test_logout_invalidates_the_session`

### `Feature\UserManagement\ProfileTest` (8)

- `test_guests_are_redirected_to_login`
- `test_student_can_view_profile`
- `test_student_can_update_name_and_email`
- `test_profile_update_cannot_change_role`
- `test_email_must_be_unique`
- `test_password_can_be_changed_with_correct_current_password`
- `test_administrators_must_keep_a_strong_password`
- `test_password_change_requires_correct_current_password`

### `Feature\UserManagement\RoleMigrationTest` (6)

- `test_the_four_predefined_roles_are_seeded_by_migration`
- `test_user_belongs_to_assigned_role_and_legacy_column_stays_in_sync`
- `test_roles_verify_command_passes_for_consistent_data`
- `test_roles_verify_command_fails_when_role_mapping_mismatches`
- `test_role_middleware_blocks_users_without_the_required_role`
- `test_role_middleware_redirects_guests_to_login`

### `Feature\UserManagement\UserAccountFactoryMethodTest` (7)

- `test_each_concrete_creator_produces_its_own_account_type`
- `test_each_concrete_creator_produces_its_own_account_type`
- `test_each_concrete_creator_produces_its_own_account_type`
- `test_each_concrete_creator_produces_its_own_account_type`
- `test_factory_method_is_abstract_on_the_creator_and_implemented_by_subclasses`
- `test_config_maps_every_predefined_role_to_a_creator`
- `test_product_specific_rules_apply_to_administrators`

## WebServices — Web Services (provider and consumer tests, all modules)

### `Feature\WebServices\AttendanceInformationApiTest` (7)

- `test_successful_attendance_response_uses_the_ifa_envelope_and_registration_api_count`
- `test_voided_records_are_excluded_from_the_active_list_and_count`
- `test_pagination_is_validated_and_applied`
- `test_unknown_and_unpublished_events_return_fail`
- `test_api_key_and_request_identifier_are_required`
- `test_response_never_exposes_emails_passwords_or_qr_secrets`
- `test_registration_service_failure_returns_an_error_envelope`

### `Feature\WebServices\AttendanceServiceClientTest` (5)

- `test_client_sends_an_authenticated_http_request_and_parses_success`
- `test_organiser_event_detail_displays_api_summary_without_hardcoded_or_local_counts`
- `test_api_unavailable_state_is_shown_gracefully`
- `test_guests_and_students_do_not_see_the_attendance_summary`
- `test_other_organisation_does_not_trigger_the_attendance_api`

### `Feature\WebServices\EventInformationApiTest` (10)

- `test_show_returns_a_published_event_in_the_ifa_envelope`
- `test_internal_events_have_no_organisation`
- `test_cancelled_events_are_visible_but_closed_for_registration`
- `test_unpublished_events_are_never_exposed`
- `test_index_lists_published_events_with_pagination`
- `test_index_filters_by_category_organisation_and_date`
- `test_empty_result_is_still_a_success`
- `test_invalid_parameters_return_fail_422`
- `test_api_key_and_request_identifier_are_required`
- `test_request_id_header_is_echoed`

### `Feature\WebServices\EventServiceClientTest` (6)

- `test_get_event_sends_an_authenticated_request_and_parses_success`
- `test_list_events_passes_filters`
- `test_fail_and_error_results_are_reported`
- `test_connection_failure_becomes_an_error_result`
- `test_is_open_for_registration_uses_the_api_flag`
- `test_organiser_verifier_consumes_the_user_information_api`

### `Feature\WebServices\RegistrationApiTest` (6)

- `test_registration_information_lists_an_events_registrations`
- `test_registration_information_status_filter`
- `test_registration_information_hides_unpublished_and_missing_events`
- `test_registration_history_returns_a_users_registrations_with_event_summary`
- `test_registration_history_for_user_without_registrations_and_unknown_user`
- `test_registration_apis_require_the_service_key`

### `Feature\WebServices\RegistrationServiceClientTest` (5)

- `test_client_calls_both_endpoints_over_http_with_the_api_key`
- `test_client_reports_unavailable_service_as_error`
- `test_profile_page_shows_history_from_the_api`
- `test_profile_page_degrades_gracefully_when_history_api_is_down`
- `test_profile_page_does_not_call_the_api_for_organisers`

### `Feature\WebServices\UserInformationApiTest` (9)

- `test_returns_user_information_in_ifa_envelope`
- `test_timestamp_alone_is_accepted_as_request_identifier`
- `test_request_id_header_is_accepted`
- `test_missing_request_identifier_returns_fail`
- `test_unknown_user_returns_fail_404`
- `test_missing_or_wrong_api_key_is_rejected`
- `test_unconfigured_api_key_returns_error`
- `test_unknown_api_route_returns_fail_envelope`
- `test_non_numeric_user_id_is_not_routed`

### `Feature\WebServices\UserServiceClientTest` (6)

- `test_success_response_is_parsed_and_request_follows_ifa`
- `test_fail_response_is_reported_as_fail`
- `test_error_response_is_reported_as_error`
- `test_unreachable_service_returns_error_without_throwing`
- `test_malformed_response_returns_error`
- `test_user_has_role_checks_the_remote_role`

## MySQL suite

Database guard: `campus_event_system_testing` only (`MySqlTestCase` + workers).

### `MySql\ParallelAttendanceTest` (5) — Module 3

- `test_a_qr_replay_race_records_exactly_one_attendance`
- `test_b_manual_versus_qr_race_keeps_one_active_attendance`
- `test_c_cancellation_versus_check_in_race_stays_consistent`
- `test_d_correction_versus_recheckin_preserves_active_marker_uniqueness`
- `test_e_database_integrity_foreign_keys_unique_indexes_and_utc_storage`

### `MySql\ParallelRegistrationTest` (2) — Module 2

- `test_a_ten_students_race_for_one_seat`
- `test_b_same_student_submits_twice_at_once`

### `MySql\RegistrationStorageTest` (3) — Module 2

- `test_registrations_table_matches_the_migration`
- `test_registration_locks_the_event_row_with_for_update`
- `test_registered_and_cancelled_times_are_stored_as_utc_datetime`

