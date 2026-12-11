<?php

return [
    'spectrum_topic_unavailable' => '選択した研究トピックは利用できなくなりました。ページを再読み込みして、再度選択してください。',
    'request_failed' => 'OSIRISはこのリクエストを完了できませんでした。',
    'request_failed_help' => '前のページに戻ってください。問題が解決しない場合は、管理者に連絡し、以下の参照情報を記載してください。',
    'check_before_retrying' => '再試行する前に、変更内容がすでに保存されていないか確認してください。',
    'request_reference' => 'エラーリファレンス',
    'admin_no_permission' => '管理画面にアクセスする権限がありません。',
    'file_partially_uploaded' => 'アップロードされたファイルは一部のみアップロードされました。',
    'file_too_big_max_2MB' => 'ファイルが大きすぎます：最大2 MBまでです。',
    'file_upload_generic' => '申し訳ありませんが、ファイルのアップロード中にエラーが発生しました。',
    'file_upload_exceeds_limit' => 'アップロードされたファイルが、php.ini の upload_max_filesize ディレクティブの制限を超えています',
    'file_upload_missing_temp' => '一時フォルダが見つかりません。',
    'file_upload_stopped' => 'PHPの拡張機能によりファイルのアップロードが阻止されました。',
    'file_upload_too_large' => 'ファイルが大きすぎます：最大{{max}}までが許可されています。',
    'file_upload_write_failed' => 'ファイルをディスクに書き込むことができませんでした。',
    'method_not_allowed_message' => '要求されたURLでは「{{method}}」メソッドは許可されていません。',
    'method_not_allowed' => 'このメソッドは許可されていません',
    'no_file_uploaded' => 'ファイルはアップロードされていません。',
    'no_values' => '値が指定されていません。',
    'organization_select_missing' => '組織は選択されていません',
    'page_not_found_message' => 'お探しのページは存在しません、または移動されました。',
    'page_not_found' => 'ページが見つかりません',
    'password_no_permission' => 'パスワードをリセットする権限はありません。',
    'something_went_wrong' => '何らかのエラーが発生しました。',
    'user_not_found' => 'ユーザーが見つかりません。',
    'username_already_taken' => 'そのユーザー名はすでに使用されています。もう一度お試しください。',
    'news_not_enabled' => 'ニュース機能は有効になっていません。',
    'infrastructure_no_edit_permission' => 'このインフラストラクチャを編集する権限はありません。',
    'why_do_i_have_to_confirm_my_authorships' => 'なぜ著作者であることを確認しなければならないのですか？',
    'but_i_have_already_confirmed_this_activity_once_that_might_be_because_as_so' => '
                    <q>
                    <b>
                    しかし、このアクティビティについてはすでに一度確認済みです。</b>
                    </q>
                    <br>
                    そうかもしれません。 というのも、アクティビティ内容が編集されると（たとえ資料の登録やタイトルのスペルミスの修正だけであっても）、すべての著者の確認がリセットされるからです。 これは、すでに確認済みのアクティビティが、あなたの知らないうちに編集されるのを防ぐためです。
                    ',
    'why_do_i_have_to_review_online_ahead_of_print_articles' => 'なぜ<q>のオンライン先行公開記事</q>をレビューしなければならないのですか？',
    'online_ahead_of_print_means_that_the_publication_is_already_available_onlin' => '
                    [オンライン先行公開]とは、その出版物がすでにオンラインで公開されているものの、実際の号への掲載はまだ予定されている段階であることを意味します。 例として、NARデータベース号が挙げられます。ここでは、9月または10月にすでにオンラインで公開されていますが、 その号が発行されるのは翌年1月になります。
                    ',
    'these_publications_cannot_be_included_in_the_reports_they_are_included_in_o' => '
                    <b>
                    これらの出版物はレポートに含めることはできません。</b>
                    これらは、見落とさないようにするため、またすでに達成された成果であるため、OSIRIS
                    に含まれています。 しかし、この理由から、その出版物が現在出版されているかどうかが定期的に問い合わせられます。 なぜなら、出版されて初めて、レポートに反映されるからです。
                    ',
    'the_bibliographic_data_must_be_checked_again_the_check_mark_for_online_ahea' => '
                    <b>
                    書誌データを再度確認する必要があります。</b>
                    「<q>
                    Online ahead of print」</q>
                    のチェックマークを解除し、通常は出版日も修正する必要があります。 さらに、書誌データそのものに変更が生じる場合もあります。そのため、すべてのデータが正しいかどうかを慎重に確認してください。
                    ',
    'why_do_i_have_to_review_these_activities' => 'なぜこれらのアクティビティを確認しなければならないのですか？',
    'in_order_to_ensure_that_the_correct_status_and_completion_date_is_always_in' => '
                    
                    ステータスが設定されているアクティビティについて、常に正しいステータスと完了日が表示されるようにするため、OSIRIS
                    は、開始日が過去であるにもかかわらずこの作業がまだ「準備中」である場合、または完了日が過去であるにもかかわらず「進行中」である場合に警告を表示します。
                    <b>
                    作業がすでに完了しているかどうかを確認してください。</b>
                    完了している場合は、作業が正常に完了したかどうかを入力し、正しい完了日をご指定ください。 作業が依然として「準備中」である場合は、新しい完了予定日を入力して期間を延長してください。
                    作業がまだ「準備中」の場合は、新しい予定完了日を入力して期間を延長してください。
                    OSIRIS
                    では、適切な時期に論文が完了したかどうかを再度確認する連絡が届きます。
                    ',
    'no_warnings' => '警告なし',
    'please_review_the_following_activities_that_were_rejected_in_the_quality_wo' => '品質管理プロセスで却下された以下のアクティビティをご確認ください：',
    'what_does_it_mean' => 'これはどういう意味ですか？',
    'reason_for_rejection' => '却下の理由',
    'edit_activity' => 'アクティビティを編集',
    'reply' => '返信',
    'please_review_the_following_authorships' => '以下の著作者情報を確認してください：',
    'approve_all' => 'すべて承認する',
    'please_confirm_possibly_again_that_you_are_the_author_and_all_details_are_c' => '必要に応じて再度確認してください。 ',
    'is_this_your_activity' => 'これはあなたのアクティビティですか？',
    'no_this_is_not_me' => 'いいえ、私ではありません',
    'status_at_this_time_point' => '現在のステータス',
    'please_review_the_following_online_ahead_of_print_articles' => '以下の記事をご確認ください：<q>オンライン先行公開</q>：',
    'this_publication_is_marked_as_online_ahead_of_print_is_it_still_not_officia' => 'この出版物は <q>オンライン先行公開</q> とマークされています。まだ正式には出版されていないのでしょうか？',
    'yes_still_online_ahead_of_print_ask_again_later' => 'はい、現在も <q>オンライン版（印刷版より先行公開）</q> （後で再度確認してください）。',
    'no_longer_online_ahead_of_print_review' => '現在は所属していません <q>オンライン先行公開</q> (書評)',
    'please_review_the_status_of_the_following_activities' => '以下のアクティビティ状況をご確認ください：',
    'the_activity_has_ended_but_the_status_is_still_in_progress_please_confirm_i' => 'アクティビティは終了しましたが、ステータスは依然として <b>進行中</b> となっています。作業が正常に完了したか否かを確認するか、期間を延長してください。',
    'the_activity_has_officially_started_but_the_status_is_still_in_preparation' => 'アクティビティは正式に開始されましたが、ステータスは依然として<b>準備中</b>となっています。ステータスを変更するか、期間を調整してください。',
    'ended_at_extend_until' => '終了日 / 延長期限',
    'in_preparation' => '準備中',
    'in_progress' => '進行中',
    'aborted' => '中止',
    'do_you_still_work_on_the_following_activities' => '現在も以下の活動に携わっていますか？',
    'yes_still_running' => 'はい、現在も在籍中',
    'no_edit' => 'いいえ（編集）',
    'please_have_a_look_at_the_following_projects' => '以下のプロジェクトをご覧ください：',
    'the_project' => 'このプロジェクト',
    'still_has_the_status_applied_is_this_correct' => 'には依然として<q>のステータスが適用されています</q>。これで正しいでしょうか？ ',
    'yes_ask_again_later' => 'はい、後で再度確認してください',
    'has_ended_you_can_either_prolong_it_or_end_it' => 'が終了しました。延長するか終了するかを選択してください：',
    'please_have_a_look_at_the_following_infrastructures' => '以下のインフラストラクチャをご確認ください：',
    'please_update_the_statistics_of' => '統計情報を更新してください ',
    'from' => '出典： ',
    'update_now' => '今すぐ更新',
    'please_review_the_following_nagoya_protocol_submissions' => '以下の名古屋議定書提出書類を確認してください：',
    'the_nagoya_protocol_compliance_for_project' => 'プロジェクトにおける名古屋議定書の遵守状況',
    'requires_your_input' => '入力が必要です。',
    'provide_input_now' => '今すぐ入力してください',
    'view_project' => 'プロジェクトを表示',
    'sometimes_other_scientists_or_members_of_the_institute_add_scientific_activ' => '
                    他の研究者や所属機関のメンバーがあなたが関与した科学アクティビティを追加することがあります。システムはそれらを自動的に割り当て、このリストに表示します。しかし、この処理では多くの誤りが生じる可能性があります。 報告目的上、書誌データが正確であるだけでなく、ユーザーの割り当ても正確でなければなりません。したがって、<b>これが あなた自身であるか</b>、あるいは単に名前が似ている誰かであるかにかかわらず、 <b>あなたの名前が正しく表記されていること</b>、そして あなたが <b>{{affiliation}}</b> に所属していたことが重要となります。
                    ',
    'i_confirm_that_i_am_the_author_of_all_of_the_following_publications_and_tha' => '私は<b>以下のすべての</b>出版物の著者であり、私の所属機関は常に{{affiliation}}であったことを確認します。',
    'yes_and_i_was_affiliated_to_the_affiliation' => 'はい、{{affiliation}}に所属していました',
    'yes_but_i_was_not_affiliated_to_the_affiliation' => 'はい、ただし{{affiliation}}には所属していませんでした',
];
