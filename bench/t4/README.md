# T4 — Giỏ hàng, đặt đơn và mã giảm giá

Ở ứng dụng web, PostgreSQL là nơi ghi đơn, chi tiết, tồn kho, mã đã dùng và giỏ hàng. Một lỗi trong bất kỳ bước nào làm rollback toàn bộ. MongoDB cung cấp giá và phiên bản sản phẩm trước khi bắt đầu transaction; ghi log hành vi và cập nhật `totalSold` diễn ra sau commit. Số tiền được tính lại ở máy chủ. Mỗi mã chỉ dùng một lần mỗi tài khoản, theo khóa duy nhất trong schema. Bấm gửi lại cùng một biểu mẫu không tạo thêm đơn.

## Chạy và demo

Trong thư mục repo:

```powershell
docker compose up -d --build
docker compose ps
docker compose cp database/postgres/005_order_idempotency.sql postgres:/tmp/t4_migration.sql
docker compose exec -T postgres psql -U vinfast -d vinfast -v ON_ERROR_STOP=1 -f /tmp/t4_migration.sql
```

Migration an toàn khi chạy lại và tự áp dụng trong lần chạy seed. Không cần xoá volume để cập nhật cơ sở dữ liệu sẵn có. Nếu cổng MongoDB 27018 đang bị bản benchmark trước dùng, đổi `MONGO_HOST_PORT` trong `.env` hoặc dừng đúng stack benchmark trước khi khởi động web.

1. Đăng nhập bằng tài khoản quản trị demo (xem README gốc). Mở **Sản phẩm và Đơn hàng → Mã giảm giá → Tạo mã giảm giá**, hoặc vào `http://localhost:8080/admin/coupons/create`.
2. Tạo mã mới, ví dụ `DEMOT4-01`, chọn giảm theo số tiền `100000` đ, giá trị đơn tối thiểu `0`, giới hạn tổng `10` lượt và giữ ngày hết hạn mặc định. Bấm **Lưu mã giảm giá**. Mã xuất hiện ngay trong danh sách với `0 / 10` lượt đã dùng.
3. Mở cửa sổ ẩn danh để giữ phiên đăng nhập admin riêng. Đăng nhập bằng tài khoản khách, thêm hai phụ kiện còn hàng và đi tới **Giỏ hàng → Tiến hành đặt hàng**. Nhập thông tin nhận hàng và mã vừa tạo, rồi bấm **Xem trước**. Bước này chưa ghi đơn hay trừ lượt.
4. Bấm **Đặt hàng** và xem tiền giảm trên đơn. Tải lại danh sách mã ở trang quản trị: số lượt đổi thành `1 / 10`. Đơn ở trạng thái chưa thanh toán; không có cổng thanh toán thật trong thay đổi T4.
5. Để minh họa luật mỗi tài khoản chỉ dùng mã một lần, tạo một giỏ mới và thử lại cùng mã bằng tài khoản khách vừa dùng. Hệ thống từ chối mã. Có thể phát hành mã mới trên Admin để tiếp tục demo bằng cùng tài khoản.

Mã giảm giá áp dụng cho đơn mua phụ kiện. Luồng đặt cọc xe vẫn dùng tiền cọc của xe và quy trình xác nhận hiện có.

### Mã mẫu và đối chiếu SQL (tùy chọn)

Script dưới đây dùng khi cần dữ liệu mẫu `T4DEMO10` hoặc ảnh đối chiếu: `verify.sql` liệt kê các đơn gần nhất và đếm lượt riêng của mã mẫu đó. Khi dùng mã tạo từ Admin, xem số lượt của mã ngay trong danh sách quản trị.

```powershell
docker compose cp bench/t4/demo_coupon.sql postgres:/tmp/t4_coupon.sql
docker compose exec -T postgres psql -U vinfast -d vinfast -v ON_ERROR_STOP=1 -f /tmp/t4_coupon.sql
docker compose cp bench/t4/verify.sql postgres:/tmp/t4_verify.sql
docker compose exec -T postgres psql -U vinfast -d vinfast -v ON_ERROR_STOP=1 -f /tmp/t4_verify.sql
```

## Kiểm tra rollback

Tạo một database riêng ở lần đầu. File schema gốc chỉ chạy trên database kiểm thử mới tạo:

```powershell
docker compose exec -T postgres createdb -U vinfast vinfast_t4_test
docker compose cp database/postgres postgres:/tmp/t4_schema
docker compose exec -T postgres psql -U vinfast -d vinfast_t4_test -v ON_ERROR_STOP=1 -f /tmp/t4_schema/001_schema.sql -f /tmp/t4_schema/002_indexes.sql -f /tmp/t4_schema/004_coupons.sql -f /tmp/t4_schema/005_order_idempotency.sql
docker compose exec -T -e APP_ENV=bench -e PG_DB=vinfast_t4_test app php bench/t4/smoke.php
```

Smoke dùng dữ liệu giả lập danh mục và PostgreSQL thật. Nó kiểm tra bốn điểm rollback, thiếu hàng ở món thứ hai, gửi lại đơn, mã hết lượt, dùng lại mã, mã hết hạn và đặt cọc đúng phiên bản. Kết quả demo trên trình duyệt với danh mục MongoDB thật được kiểm tra theo các bước trên.

`docker compose exec -T app php bench/t4/reconcile_sold.php PRODUCT_ID` tính lại bộ đếm MongoDB cho một sản phẩm từ các đơn chưa hủy. Thực hiện trên local khi tạm dừng ghi đơn để tránh ghi đè cập nhật đồng thời. Đối soát không phải transaction xuyên hai DB.

Benchmark 10.000 yêu cầu ở báo cáo là phép đo riêng; smoke trên repo này kiểm tra đúng/sai, không sinh số liệu hiệu năng mới. Đích PR của nhóm: `develop-hybrid`.
