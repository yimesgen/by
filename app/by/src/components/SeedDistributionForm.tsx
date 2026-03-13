import { ChangeEvent, useEffect, useState } from "react";
import axios from "axios";
import { API_URL, DOMAIN } from "../const.ts";
import BatchList from "../BatchList.tsx";
import styles from "../App.module.css"
import styled from "styled-components";

const Button = styled.button`
padding: 0.5rem;
border-radius: 0.25rem;
background-color:black;
color:white;
&:hover{
cursor:pointer;
background-color:lightgreen;
}
`

const ButtonGroup = styled.div`
display:flex;
flex-direction: row;
padding: 0.25rem;
column-gap: 0.25rem;
`
const Link = styled.a`
padding: 0.5rem;
border-radius: 0.25rem;
background-color:black;
color:white !important;
&:visited{
color:white !important;
}
`;
type Customer = {
    phone_number: string | number | readonly string[] | undefined;
    name: string,
    kebele: string,
    shalagi_number: string,
    seed_type: string,
    qty: string,
    invoice_id?: string
    invoice_label?: string
    invoice_link?: string
    batch: string,
    date_created?: string
    total_price?: number
}
export default function SeedDistributionForm() {

    const [newCustomer, setNewCustomer] = useState<Customer>({
        name: '', kebele: '', shalagi_number: '', seed_type: '', qty: ''
        , batch: ''
        , invoice_id: ''
        , invoice_link: '',
        phone_number: ''
    })
    const [customers, setCustomers] = useState<Customer[]>([])
    const [errors, setErrors] = useState<Omit<keyof Customer, string>>()
    const [exportErrors, setExportErrors] = useState()
    const [productTitle, setProductTitle] = useState('No product selected ')
    const [pagination, setPagination] = useState<{
        currentPage: number, total: number, limit: number
    }>({
        currentPage: 0,
        total: 0,
        limit: 35
    })
    const ExportTypeButton = styled(Button)((props: any) => ({
        padding: '0.25rem',
        'border-radius': '25%',
        'font-size': '10px',
        'font-weight': 'bold',
        'background-color': props?.filterType == exportOptions.range ? 'lightgreen' : 'black'
    }));
    async function addCustomer() {
        let token: any = document.getElementsByName('token')?.[0];
        if (token) {
            token = token.getAttribute('value')
        }
        if (token) {
            axios.postForm(DOMAIN + "/custom/testmodule/seed_distribution.php?action=add_line&token=" + token, newCustomer).then(r => {
                setCustomers([r.data.customer, ...customers])
                setNewCustomer({ name: '', shalagi_number: '', qty: '', kebele: "", seed_type: '', invoice_id: '', batch: '', phone_number: '' })
            }).catch((e) => {
                console.log(e);
                setErrors(e?.response?.data?.errors)
            })
        }
    }

    const handleChange = (type: string) => (e: ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
        setNewCustomer({ ...newCustomer, [type]: e.target.value })
    }

    const [exportOptions, setExportOptions] = useState<
        {
            isExporting: boolean,
            range: 'week' | 'yesterday' | 'range' | 'today' | 'range' | ''
            rangeValue?: { start: '', end: '' }
            url?: string
        }>({
            isExporting: false,
            range: 'week',
            url: ''
        })


    const fetchProductInfo = () => {
        // Local key.
        // const API_KEY = '695aa3f0aff3e85548fd1e4b548ebfa5caf48d08';
        // Remote key for barite.adudawe.com
        const API_KEY = '9e30cd9a931d8e92e728f535cb306a16f264fd43';

        return axios.get(DOMAIN + '/api/index.php/products/ref/' + newCustomer.seed_type, {
            headers: {
                'DOLAPIKEY': API_KEY
                , 'Content-Type': 'application/json'
            }
        }).then(r => {
            // console.log(r.data)
            setProductTitle(r.data.label)
        }).catch(e => {

        })
    }
    useEffect(() => {
        setProductTitle('No product selected')
        if (newCustomer.seed_type.length > 3) {
            fetchProductInfo()
        }
    }, [newCustomer.seed_type])
    const fetchItems = () => {
        axios.get(DOMAIN + `/custom/testmodule/seed_distribution.php?action=list&limit=${pagination.limit}&page=${pagination.currentPage}`).then(r => {
            console.log(r.data);
            setCustomers(r.data.items)
            setPagination({ ...pagination, total: r.data.total })
        })

    }

    useEffect(() => {
        fetchItems()
    }, [pagination.currentPage])
    function renderLinks(): import("react").ReactNode {
        let i = 0;
        const r = [];
        for (i = 0; i < Math.ceil(pagination.total / pagination.limit); i++) {
            r.push(i)
        }
        return <div className=" bg-gray justify-center flex gap-2 items-center flex-wrap">{r.map((k) => <button
            disabled={k == pagination.currentPage}
            className={` px-2 py-1 rounded-md bg-black text-white bold text-lg ${k == pagination.currentPage ? styles.currentPageLink : ''}`}
            onClick={() => setPagination({ ...pagination, currentPage: k })}> {k + 1}</button>
        )}</div>
    }
    const handleIsExporting = () => {
        // console.log(exportOptions);

        setExportOptions({ ...exportOptions, isExporting: true })
    }
    const handleExportTypeSelect = (range) => () => {
        setExportOptions({ ...exportOptions, range: range })
    }
    const handleDateRangeChange = (point: 'start' | 'end') => (e) => {
        if (point == 'start')
            setExportOptions({ ...exportOptions, rangeValue: { ...exportOptions.rangeValue, start: e.target.value } })
        else
            setExportOptions({ ...exportOptions, rangeValue: { ...exportOptions.rangeValue, end: e.target.value } })
    }

    useEffect(() => {
        setExportOptions({ ...exportOptions, range: 'week', rangeValue: { start: '', end: '' } })
    }, [exportOptions.isExporting])
    useEffect(() => {
        if (exportOptions.range == 'range') {
            if (!exportOptions.rangeValue?.start ) {
                setExportErrors({ export: 'Set at least start date for export.' })
            }
        }else{
            setExportErrors({})
        }

        let url = DOMAIN + "/custom/testmodule/export_seed_distribution.php";
        url += '?range=' + exportOptions.range
        if (exportOptions.range == 'range') {
            if (exportOptions.rangeValue?.start) {
                url += `&start=${exportOptions.rangeValue.start}`
            }
            if (exportOptions.rangeValue?.end) {
                url += `&end=${exportOptions.rangeValue.end}`
            }
        }
        setExportOptions({ ...exportOptions, url: url })
    }, [exportOptions.range, exportOptions.rangeValue])
    return (
        <>
            <h1 className={'a-title'}>
                Improved Seed Distribution Form
            </h1>
            <div className="a-col">
                {Object.values(errors ?? {})?.slice(0, 1)?.map(e => {
                    return <div className={styles.errorMessage}>{e}</div>;
                })}
            </div>
            <div className="flex flex-col">
                <div className="flex flex-col gap-1 ">
                    <div className="flex flex-col gap-2 border-b-1 pb-1">
                        <div className={styles["noprint"]}>
                            <div className={'flex flex-row items-stretch  justify-evenly gap-1'}>
                                <div className="flex flex-row"><span className="flex flex-row items-center">Customer:</span> <input value={newCustomer.name} type="text" onChange={handleChange('name')} /></div>
                                <div className="flex flex-row"><span className="flex flex-row items-center">Kebele: </span><input value={newCustomer.kebele} type="text" onChange={handleChange('kebele')} /></div>
                                <div className="flex flex-row"><span className="flex flex-row items-center">Shalagi Number:</span> <input value={newCustomer.shalagi_number} type="text" onChange={handleChange('shalagi_number')} /></div>
                                <div className="flex flex-row"><span className="flex flex-row items-center">Phone Number:</span> <input value={newCustomer.phone_number} type="text" onChange={handleChange('phone_number')} /></div>
                            </div>
                            <div className={'flex flex-row items-stretch  justify-evenly gap-1'}>
                                <div className="flex flex-col align-end">
                                    <div className="italic bold">{productTitle}</div>
                                    <div className="flex flex-row "><span className="flex flex-row items-center">Seed Type:</span> <input type="text" value={newCustomer.seed_type} onChange={handleChange('seed_type')} /></div>
                                </div>
                                <div className="flex flex-row items-end  justify-evenly ">
                                    <span className="flex flex-row items-center bold" style={{fontWeight:'bold'}}>Batch No:</span>
                                    <BatchList
                                        showZeroQuantityBatch={true}
                                        productId={newCustomer.seed_type} byRef={true} onBatchChange={(newBatch: any) => {
                                            setNewCustomer({ ...newCustomer, batch: newBatch })
                                        }} />
                                </div>
                                <div className="flex flex-row items-end"><span className="flex flex-row items-center">Quantity:</span> <input value={newCustomer.qty} type="text" onChange={handleChange('qty')} /></div>
                            </div>
                            <div className="flex flex-row  gap-1"><button type="button" className="a-btn" onClick={addCustomer}>Add</button></div>
                        </div>
                    </div>
                    <div>
            <div className="a-col">
                {Object.values(exportErrors ?? {})?.slice(0, 1)?.map(e => {
                    return <div className={styles.errorMessage}>{e}</div>;
                })}
            </div>
                        <div className="flex flex-row gap-1 p-1 justify-content">
                            {!exportOptions.isExporting && <Button onClick={handleIsExporting}>Export</Button>}
                            <ButtonGroup className="flex flex-row gap-1">
                                {
                                    exportOptions.isExporting &&
                                    <>
                                        <ExportTypeButton filterType="today" onClick={handleExportTypeSelect('today')}>Today's</ExportTypeButton>
                                        <ExportTypeButton filterType="yesterday" onClick={handleExportTypeSelect('yesterday')}>Yesterday's</ExportTypeButton>
                                        <ExportTypeButton filterType="week" onClick={handleExportTypeSelect('week')}>This week's</ExportTypeButton>
                                        <ExportTypeButton filterType="range" onClick={handleExportTypeSelect('range')}>Date Range</ExportTypeButton>
                                    </>
                                }
                                {exportOptions.range == 'range' && <><button onClick={handleExportTypeSelect('range')}>Select Range</button>
                                    <input type="date" name="start" onChange={handleDateRangeChange('start')} />
                                    <input type="date" name="end" onChange={handleDateRangeChange('end')} /></>}
                                {/* <a target='_blank' href={DOMAIN + `/custom/testmodule/export_seed_distribution.php&export_type=${exportOptions.range}`}>Export to Excel</a> */}
                            </ButtonGroup>
                            {exportOptions.isExporting && <Button onClick={() => { setExportErrors({});setExportOptions({ ...exportOptions, isExporting: false }) }}>x</Button>}
                            {exportOptions.isExporting && exportOptions?.url && <Link href={exportOptions.url}>Download</Link>}
                        </div>
                        {renderLinks()}</div>
                    <div className="a-col a-striped text-md">
                        <div className="a-row">
                            <div>Name</div>
                            <div>Address</div>
                            <div>Seed Type</div>
                            <div>Qty</div>
                            <div>Invoice</div>
                            <div>Total Price</div>
                            <div>Date</div>
                        </div>
                        {customers.map(c => {
                            return <div className="a-row text-sm">
                                <div>{c.name}</div>
                                <div>{c.shalagi_number}</div>
                                <div>{c.seed_type}</div>
                                <div>{c.qty}</div>
                                <div><a href={c?.invoice_link}>{c?.invoice_label}</a></div>
                                <div>{c.total_price}</div>
                                <div>{c?.date_created}</div>
                            </div>
                        })}
                        {renderLinks()}
                    </div>
                </div>
            </div >
        </>
    );
}
