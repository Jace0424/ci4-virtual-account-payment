#!/usr/bin/env bash
# 주문 생성 → 가상계좌 발급 → 입금(모의 은행) → 부분 환불 흐름을 한 번에 실행합니다.
# 사용법: ./scripts/demo.sh [BASE_URL]   (기본값 http://localhost:8080)
set -euo pipefail

BASE="${1:-http://localhost:8080}"
json() { php -r '$d = json_decode(stream_get_contents(STDIN), true); echo $d["data"]'"$1"', PHP_EOL;'; }
key() { php -r 'echo bin2hex(random_bytes(8));'; }

echo "1) 주문 생성"
ORDER_NO=$(curl -s -X POST "$BASE/api/v1/orders" -H 'Content-Type: application/json' -H "Idempotency-Key: $(key)" \
  -d '{"customer_name":"홍길동","product_name":"백엔드 강의","amount":39000}' | json '["order"]["order_no"]')
echo "   order_no = $ORDER_NO"

echo "2) 가상계좌 발급"
ISSUE=$(curl -s -X POST "$BASE/api/v1/orders/$ORDER_NO/virtual-account" -H 'Content-Type: application/json' \
  -H "Idempotency-Key: $(key)" -d '{"bank_code":"S01","depositor_name":"홍길동"}')
PAYMENT_KEY=$(echo "$ISSUE" | json '["payment"]["payment_key"]')
echo "   $(echo "$ISSUE" | json '["payment"]["bank_name"]') $(echo "$ISSUE" | json '["payment"]["account_number"]') (payment_key = $PAYMENT_KEY)"

echo "3) 고객 입금 (모의 은행 → 서명된 웹훅)"
curl -s -X POST "$BASE/mock-bank/deposits" -H 'Content-Type: application/json' \
  -d "{\"payment_key\":\"$PAYMENT_KEY\",\"event_id\":\"evt_demo_$ORDER_NO\"}" | json '["result"]["result"]'
echo "   같은 웹훅 재전송 →"
curl -s -X POST "$BASE/mock-bank/deposits" -H 'Content-Type: application/json' \
  -d "{\"payment_key\":\"$PAYMENT_KEY\",\"event_id\":\"evt_demo_$ORDER_NO\"}" | json '["result"]["result"]'

echo "4) 9,000원 부분 환불"
curl -s -X POST "$BASE/api/v1/orders/$ORDER_NO/refunds" -H 'Content-Type: application/json' -H "Idempotency-Key: $(key)" \
  -d '{"amount":9000,"reason":"부분 환불","refund_bank_code":"T02","refund_account_number":"110-123-456789","refund_holder":"홍길동"}' \
  | json '["order"]["status"]'

echo "5) 최종 상태"
curl -s "$BASE/api/v1/orders/$ORDER_NO"
echo
