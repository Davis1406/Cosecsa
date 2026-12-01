{{--
    Sample blocks for the live preview of the "Fellow Card & Voting Details"
    draft (sent by the voting site, see its MisEmailTemplate). They stand in for
    the @{{fellow_card}} and @{{how_to_vote}} placeholders, which the voting site
    fills in per Fellow. Included inside the form's script.
--}}
var fellowCardImage = '{{ asset('dist/img/sample-fellow-card.png') }}';
@verbatim
var sampleBlocks = {
    fellow_card: `<img src="__CARD_SRC__" width="506" alt="COSECSA Fellow Card for Dr. Example, paid up 2026"
     style="display:block; width:100%; max-width:506px; height:auto; margin:0 auto 18px; border:1px solid #e8e0de; border-radius:12px;">

<table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px; font-size:14px; color:#2d2d2d; border-collapse:collapse;">
                        <tr>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; color:#777777; width:38%;">Name</td>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; font-weight:700;">Dr. Example</td>
            </tr>
                                <tr>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; color:#777777; width:38%;">Fellowship ID</td>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; font-weight:700;">0735</td>
            </tr>
                                <tr>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; color:#777777; width:38%;">Category</td>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; font-weight:700;">Fellow by Examination</td>
            </tr>
                                <tr>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; color:#777777; width:38%;">Fellow since</td>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; font-weight:700;">2012</td>
            </tr>
                                <tr>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; color:#777777; width:38%;">Country</td>
                <td style="padding:7px 0; border-bottom:1px solid #eeeeee; font-weight:700;">Tanzania</td>
            </tr>
                <tr>
        <td style="padding:9px 0; color:#777777;">Payment status</td>
        <td style="padding:9px 0;">
            <span style="display:inline-block; background:#15803d; color:#ffffff; font-weight:700; font-size:12px; letter-spacing:.5px; padding:4px 12px; border-radius:20px;">&#10003; PAID UP 2026</span>
        </td>
    </tr>
</table>

<p style="margin:0 0 18px; padding:12px 16px; background:#fff8e1; border-left:4px solid #FEC503; font-size:14px; line-height:1.6; color:#2d2d2d;">
    <strong>Have this card ready at the entrance.</strong> Its QR code is scanned before the Annual General Meeting and
    the voting. Show it on your phone, or print the attached PDF.
</p>`.replace('__CARD_SRC__', fellowCardImage),
    how_to_vote: `<h3 style="margin:24px 0 12px; font-size:16px; color:#a02626;">How to vote</h3>
<table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px; border-collapse:collapse;">
            <tr>
            <td style="width:44px; vertical-align:top; padding:0 0 4px;">
                <div style="width:30px; height:30px; line-height:30px; border-radius:15px; background:#a02626; color:#ffffff; text-align:center; font-weight:700; font-size:14px;">1</div>
                                    <div style="width:2px; height:18px; margin:4px 0 0 14px; background:#FEC503;"></div>
                            </td>
            <td style="vertical-align:top; padding:3px 0 10px; font-size:14px; line-height:1.5; color:#444444;">
                <strong style="color:#1f1f1f;">Check in.</strong> Show the QR code on your Fellow Card at the registration desk.
            </td>
        </tr>
            <tr>
            <td style="width:44px; vertical-align:top; padding:0 0 4px;">
                <div style="width:30px; height:30px; line-height:30px; border-radius:15px; background:#a02626; color:#ffffff; text-align:center; font-weight:700; font-size:14px;">2</div>
                                    <div style="width:2px; height:18px; margin:4px 0 0 14px; background:#FEC503;"></div>
                            </td>
            <td style="vertical-align:top; padding:3px 0 10px; font-size:14px; line-height:1.5; color:#444444;">
                <strong style="color:#1f1f1f;">Sign in.</strong> Open the voting portal on your phone with your Vote ID and password.
            </td>
        </tr>
            <tr>
            <td style="width:44px; vertical-align:top; padding:0 0 4px;">
                <div style="width:30px; height:30px; line-height:30px; border-radius:15px; background:#a02626; color:#ffffff; text-align:center; font-weight:700; font-size:14px;">3</div>
                                    <div style="width:2px; height:18px; margin:4px 0 0 14px; background:#FEC503;"></div>
                            </td>
            <td style="vertical-align:top; padding:3px 0 10px; font-size:14px; line-height:1.5; color:#444444;">
                <strong style="color:#1f1f1f;">Choose.</strong> When a position opens, pick your candidate (or Yes / No, or Abstain) and tap Submit Vote.
            </td>
        </tr>
            <tr>
            <td style="width:44px; vertical-align:top; padding:0 0 4px;">
                <div style="width:30px; height:30px; line-height:30px; border-radius:15px; background:#a02626; color:#ffffff; text-align:center; font-weight:700; font-size:14px;">4</div>
                            </td>
            <td style="vertical-align:top; padding:3px 0 10px; font-size:14px; line-height:1.5; color:#444444;">
                <strong style="color:#1f1f1f;">Confirm.</strong> Tick the box and tap Cast My Vote. Then wait for the next position.
            </td>
        </tr>
    </table>
<p style="margin:0 0 16px; font-size:14px;">
    <a href="https://voting.cosecsamis.org/how-to-vote" style="color:#a02626; font-weight:700;">See the picture guide &rarr;</a>
</p>`
};
@endverbatim
