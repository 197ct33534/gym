# FIT90 · ERD và schema logic MySQL 8
[Kiến trúc](02-Architecture.md) · [Kế hoạch](04-Sprints.md)

~~~mermaid
erDiagram
  users ||--o| user_profiles : "user_id"
  users ||--o{ daily_goals : "user_id"
  users ||--o{ weight_logs : "user_id"
  users ||--o{ body_measurements : "user_id"
  users |o--o{ foods : "user_id"
  foods ||--o{ food_nutrition : "food_id"
  users ||--o{ food_favorites : "user_id"
  foods ||--o{ food_favorites : "food_id"
  users ||--o{ meal_logs : "user_id"
  meal_logs ||--o{ meal_log_items : "meal_log_id"
  food_nutrition |o--o{ meal_log_items : "food_nutrition_id"
  recognitions |o--o{ meal_log_items : "recognition_id"
  users ||--o{ meal_plans : "user_id"
  meal_plans ||--o{ meal_plan_items : "meal_plan_id"
  food_nutrition ||--o{ meal_plan_items : "food_nutrition_id"
  users ||--o{ workout_plans : "user_id"
  users |o--o{ exercises : "user_id"
  workout_plans ||--o{ workout_plan_exercises : "workout_plan_id"
  exercises ||--o{ workout_plan_exercises : "exercise_id"
  users ||--o{ workout_logs : "user_id"
  workout_plans |o--o{ workout_logs : "workout_plan_id"
  workout_logs ||--o{ workout_sets : "workout_log_id"
  exercises ||--o{ workout_sets : "exercise_id"
  users ||--o{ water_logs : "user_id"
  users ||--o{ habit_logs : "user_id"
  users ||--o{ ai_conversations : "user_id"
  ai_conversations ||--o{ ai_messages : "ai_conversation_id"
  users ||--o{ recognitions : "user_id"
  users ||--o{ write_requests : "user_id"
~~~

## Quy ước
Tất cả bảng có id BIGINT UNSIGNED PK tăng tự động, created_at và updated_at DATETIME(6) UTC. Cột *_id cùng kiểu PK, có FK và index theo cạnh ERD, ngoại trừ resource_id chỉ là tham chiếu kết quả chống lặp. FK mặc định RESTRICT, CASCADE cho mục yêu thích khi xóa vật lý. Không cascade xóa lịch sử khi thay đổi danh mục.
- Mặc định VARCHAR(255) NOT NULL. ? cho NULL, U cho UNIQUE, I(...) cho INDEX. D DATE, T DATETIME(6) UTC, Y TINYINT UNSIGNED, I INT UNSIGNED, X TEXT, J JSON, V DECIMAL(14,2).
- B DECIMAL(7,2), Q DECIMAL(14,6), N DECIMAL(12,3). @ mở rộng thành logged_on DATE và timezone VARCHAR(64) tên IANA tại lúc ghi. # mở rộng thành kcal N, protein_g N, carbs_g N, fat_g N.
- UUID dùng CHAR(36), hash CHAR(64). Cột ngày nghiệp vụ không dịch lại khi đổi múi giờ. Bảng hạ tầng session, password reset, cache và queue theo migration framework, ngoài ERD nghiệp vụ.

| Bảng | Cột ngoài phần chung | Khóa ghép và chỉ mục |
|---|---|---|
| users | name, email U, password, email_verified_at T?, remember_token? | — |
| user_profiles | user_id U, age Y, age_as_of D, sex, height_cm B, initial_kg B, target_kg B, activity_level, occupation, sessions_per_week Y, meals_per_day Y, budget V?, timezone | — |
| daily_goals | user_id, effective_on D, revision I, kcal_min N, kcal_target N, kcal_max N, protein_min N, protein_target N, protein_max N, carbs_target N?, fat_target N?, water_ml I?, sleep_minutes I?, active_minutes I?, timezone | U(user_id,effective_on,revision) |
| weight_logs | user_id, @, kg B | U(user_id,logged_on) |
| body_measurements | user_id, @, waist_cm B | U(user_id,logged_on) |
| foods | user_id?, name, preparation, base_unit, serving_size Q, serving_label, density_g_ml Q?, source | I(user_id,name) |
| food_nutrition | food_id, version I, basis_qty Q, #, source_ref, verified_at T? | U(food_id,version) |
| food_favorites | user_id, food_id | U(user_id,food_id) |
| meal_logs | user_id, @, slot, photo_path? | U(user_id,logged_on,slot) |
| meal_log_items | meal_log_id, food_nutrition_id?, recognition_id?, name, amount Q, unit, base_qty Q, conversion J, #, origin, ranges J?, confirmed_at T | I(meal_log_id,origin) |
| meal_plans | user_id, week_start D, timezone, title | U(user_id,week_start) |
| meal_plan_items | meal_plan_id, day_offset Y, slot, recipe, food_nutrition_id, amount Q, unit, base_qty Q, conversion J | I(meal_plan_id,day_offset,slot) |
| workout_plans | user_id, weekday Y, title, valid_from D, valid_until D?, timezone | I(user_id,weekday,valid_from) |
| exercises | user_id?, name, muscle_group, instructions X? | I(user_id,name) |
| workout_plan_exercises | workout_plan_id, exercise_id, position Y, sets Y, reps Y, load_kg B?, rest_seconds I | U(workout_plan_id,position) |
| workout_logs | user_id, workout_plan_id?, @, started_at T, finished_at T?, plan_snapshot J | I(user_id,logged_on) |
| workout_sets | workout_log_id, exercise_id, exercise_name, position Y, set_no Y, reps I, load_kg B, rest_seconds I | U(workout_log_id,position,set_no) |
| water_logs | user_id, @, drank_at T, volume_ml I | I(user_id,logged_on) |
| habit_logs | user_id, @, sleep_minutes I?, active_minutes I? | U(user_id,logged_on) |
| ai_conversations | user_id, title, timezone | I(user_id,updated_at) |
| ai_messages | ai_conversation_id, role, content X?, status, context_date D, timezone, model?, request_uuid U | I(ai_conversation_id,created_at) |
| recognitions | user_id, @, slot, image_path?, status, proposal J?, answers J?, expires_at T, confirmed_at T? | I(user_id,status), I(expires_at) |
| write_requests | user_id, request_uuid, payload_hash, resource_type, resource_id BIGINT | U(user_id,request_uuid) |

## Ràng buộc và quan hệ Eloquent
- User hasOne UserProfile và hasMany các bảng có user_id còn lại. Bản ghi con belongsTo cha theo FK. Foods và exercises có user_id NULL là kho chung chỉ đọc. User belongsToMany Food qua food_favorites. Food hasMany FoodNutrition, khai báo tên bảng food_nutrition tường minh. MealLog, MealPlan, WorkoutLog và AiConversation lần lượt hasMany items, items, sets và messages. WorkoutPlan hasMany WorkoutPlanExercise có thứ tự.
- SoftDeletes cho foods, exercises, meal_logs, meal_log_items, weight_logs, body_measurements, workout_plans, workout_logs, water_logs, habit_logs và meal_plans. Khôi phục bản ghi cũ khi dùng lại khóa tự nhiên, lọc cả cha đã xóa khi tính tổng. Xóa hội thoại và tin con trong transaction theo yêu cầu. Dọn ảnh không còn tham chiếu sau commit.
- daily_goals chỉ thêm phiên bản, lấy effective_on gần nhất ≤ ngày xem rồi revision lớn nhất. Khóa hồ sơ khi cấp revision. Kiểm tra 0 < min ≤ target ≤ max. Cân và vòng bụng tách riêng để nhập độc lập. Tính tuổi từ tuổi khai báo và mốc cập nhật ở mức xấp xỉ.
- slot thuộc breakfast/lunch/dinner, day_offset 0–6, weekday ISO 1–7. Một workout_plan là một buổi lặp theo thứ, không cho khoảng hiệu lực cùng thứ chồng nhau trong cùng tài khoản. Kiểm tra khi khóa user. Chỉ tính buổi có finished_at và ít nhất một hiệp. Nghỉ và tải có thể bằng 0.
- base_unit là g hoặc ml. serving_size tính theo đơn vị gốc. Nhân số serving với serving_size. Đổi ml sang g bằng nhân density_g_ml, chiều ngược lại chia. Thiếu mật độ thì từ chối chuyển chéo. Lượng, hệ số và basis_qty phải dương. Từng chỉ số = lượng gốc × giá trị nguồn / basis_qty. Dùng số thập phân, làm tròn khi ghi dòng đến 3 chữ số, chỉ làm tròn hiển thị sau khi cộng.
- Mỗi phiên bản dinh dưỡng bất biến. conversion lưu đơn vị gốc, cỡ suất và mật độ tại thời điểm chọn. Kế hoạch tham chiếu phiên bản cố định. Nhật ký đọc trực tiếp bốn số snapshot. Sửa lượng dựa trên phiên bản và hệ số cũ. Thay món tạo snapshot mới.
- origin là catalog, manual hoặc ai_estimate. catalog bắt buộc food_nutrition_id. ai_estimate bắt buộc recognition_id, ranges chứa min/max cho bốn chỉ số và confirmed_at. Một ảnh có thể tạo nhiều dòng. Chỉ dùng recognition thuộc cùng user, kiểm tra quyền cả các FK lồng nhau.
- Seeder tách dữ liệu tham khảo có nguồn và fixture test. Không tạo tài khoản thật, lịch sử giả hay số dinh dưỡng thiếu nguồn. Tùy chọn ban đầu nằm trong cấu hình onboarding, ghi sau xác nhận. Kiểm thử seed hai lần không trùng.
