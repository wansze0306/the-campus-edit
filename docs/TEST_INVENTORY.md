# Automated Test Inventory

Generated on 12 Dec 2026 (Phase 3.1 final acceptance review) from `phpunit --list-tests`. Main suite (SQLite in memory, `php artisan test`): **330 tests**. Isolated MySQL suite (`php vendor/bin/phpunit -c phpunit.mysql.xml`, database `campus_event_system_testing` only): **5 tests**.

## Summary

| Area | Owner | Files | Tests |
| --- | --- | --- | --- |
| Unit | Laravel default unit test | 1 | 1 |
| EventManagement | Module 1 – Event Management (Lee Wan Sze) | 14 | 136 |
| EventRegistration | Module 2 – Event Registration (Gan Li Hui) | 11 | 100 |
| Other (Feature root) | Shared / regression | 2 | 3 |
| UserManagement | Module 4 – User Management (Rafael Hon Zhong Hang) | 6 | 48 |
| WebServices | Web Services (provider and consumer tests, all modules) | 6 | 42 |
| **Main suite total** | | 40 | **330** |
| MySQL suite | Module 2 – Event Registration (Gan Li Hui) | 2 | 5 |

## Count reconciliation (308 → 330)

| Step | Change | Total |
| --- | --- | --- |
| End of Phase 3 | Baseline | 308 |
| Final acceptance audit | +2 `HomepageRegistrationLinkTest` (`test_student_sees_my_registrations_link_before_profile`, `test_guests_and_non_students_do_not_see_the_link`), +2 `RegistrationHistoryTest` (`test_history_sorts_each_section_as_a_calendar`, `test_profile_panel_lists_most_recent_registrations_first`) | 312 |
| Phase 3.1 | +17 `RegistrationFlowTest` | 329 |
| Phase 3.1 | −1 `RegisterForEventTest`: `test_guest_sees_sign_in_prompt_on_event_page` and `test_signed_in_user_returning_from_login_lands_on_registration_panel` were replaced by `test_guest_sees_register_now_link_to_the_review_page`, because `GET /events/{event}/register` now renders the review page instead of redirecting to the event panel (covered by `RegistrationFlowTest`) | 328 |
| Phase 3.1 | Renamed only (no count change): `CancelRegistrationTest::test_cancel_routes_reject_get_requests` → `test_get_on_the_cancel_url_only_shows_the_confirmation_page`; `CsrfProtectionTest::test_event_page_form_carries_the_session_token` → `test_review_page_form_carries_the_session_token` | 328 |
| Phase 3.1 final acceptance review | +2 `RegistrationQrTest` (`test_verify_page_is_rate_limited`, `test_download_is_refused_to_guests_and_for_cancelled_registrations`) | 330 |

## Unit — Laravel default unit test

### `Unit\ExampleTest` (1)

- `test_that_true_is_true`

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

### `Feature\EventManagement\HomepageEventsTest` (5)

- `test_published_upcoming_events_appear_in_gallery_and_timeline`
- `test_unpublished_past_and_cancelled_events_are_not_shown`
- `test_original_editorial_content_is_kept_when_nothing_is_published`
- `test_homepage_design_features_are_preserved_with_database_events`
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

### `MySql\ParallelRegistrationTest` (2)

- `test_a_ten_students_race_for_one_seat`
- `test_b_same_student_submits_twice_at_once`

### `MySql\RegistrationStorageTest` (3)

- `test_registrations_table_matches_the_migration`
- `test_registration_locks_the_event_row_with_for_update`
- `test_registered_and_cancelled_times_are_stored_as_utc_datetime`

