Option Explicit

' Template Roster Tim Safety (/dms/master-roster/upload, tab Tim Safety).
' Dropdown multi-pilih untuk baris "Lokasi" dan "Yang dicek" di sheet Roster:
' setiap pilihan dari daftar sheet Master DITAMBAHKAN ke isi sel dengan koma
' (Disposal lalu BMO 1 -> "Disposal, BMO 1"); memilih item yang sudah ada
' MENGHAPUSNYA dari sel. Untuk mengosongkan sel tekan Delete.
' Sumber kode ini disimpan di resources/excel/tim-safety-multi-pilih.bas;
' vbaProject.bin dibangun ulang dengan scripts/excel/bangun-vba-tim-safety.ps1.

Private Sub Workbook_SheetChange(ByVal Sh As Object, ByVal Target As Range)
    Dim kolomMaster As String, label As String
    Dim baru As String, lama As String

    If Sh.Name <> "Roster" Then Exit Sub
    If Target.Cells.Count <> 1 Then Exit Sub
    If Target.Column < 11 Or Target.Row < 7 Then Exit Sub

    label = LCase(Trim(CStr(Sh.Cells(Target.Row, 10).Value)))
    If label = "lokasi" Then
        kolomMaster = "A"
    ElseIf label = "yang dicek" Then
        kolomMaster = "B"
    Else
        Exit Sub
    End If

    baru = Trim(CStr(Target.Value))
    If baru = "" Then Exit Sub
    ' Hanya pilihan tunggal dari daftar Master yang digabung; ketikan bebas
    ' (mis. sudah berisi koma) dibiarkan apa adanya.
    If Application.WorksheetFunction.CountIf(Me.Worksheets("Master").Range(kolomMaster & ":" & kolomMaster), baru) = 0 Then Exit Sub

    On Error GoTo Selesai
    Application.EnableEvents = False
    Application.Undo
    lama = Trim(CStr(Target.Value))
    Target.Value = Gabung(lama, baru)
Selesai:
    Application.EnableEvents = True
End Sub

Private Function Gabung(ByVal lama As String, ByVal baru As String) As String
    Dim bagian As Variant, i As Long, hasil As String, ada As Boolean

    If lama = "" Then
        Gabung = baru
        Exit Function
    End If

    bagian = Split(Replace(lama, ";", ","), ",")
    For i = LBound(bagian) To UBound(bagian)
        bagian(i) = Trim(bagian(i))
        If StrComp(bagian(i), baru, vbTextCompare) = 0 Then
            ada = True
        ElseIf bagian(i) <> "" Then
            If hasil <> "" Then hasil = hasil & ", "
            hasil = hasil & bagian(i)
        End If
    Next i

    If Not ada Then
        If hasil <> "" Then hasil = hasil & ", "
        hasil = hasil & baru
    End If
    Gabung = hasil
End Function
